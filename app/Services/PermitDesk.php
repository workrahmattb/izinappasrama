<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use stdClass;

class PermitDesk
{
    public const LABELS = [
        'ready' => 'Siap keluar',
        'out' => 'Sudah keluar',
        'returned' => 'Sudah kembali',
        'overdue' => 'Terlambat',
        'cancelled' => 'Dibatalkan',
        'expired' => 'Kedaluwarsa',
    ];

    public static function uid(string $uid): string
    {
        return strtoupper(trim($uid));
    }

    /** @return array{id:int, result:string} */
    public function scan(string $desk, int $stationId, string $uid): array
    {
        Gate::authorize($desk);
        $uid = self::uid($uid);
        Validator::validate(['uid' => $uid], ['uid' => ['required', 'regex:/\A[0-9A-F]{1,64}\z/']]);
        abort_unless(RateLimiter::attempt('rfid:'.auth()->id(), 120, fn () => true, 60), 429);

        return DB::transaction(function () use ($desk, $stationId, $uid) {
            $station = $this->station($desk, $stationId);
            $card = DB::table('cards')->where('uid', $uid)->first();
            $teacher = $card?->teacher_id ? DB::table('teachers')->where('id', $card->teacher_id)->lockForUpdate()->first() : null;
            $lastTeacherTap = $teacher ? DB::table('scan_logs')->where('teacher_id', $teacher->id)
                ->whereIn('result', ['teacher_out', 'teacher_in'])->orderByDesc('id')->lockForUpdate()->first() : null;
            $recentTeacherTap = $lastTeacherTap
                && CarbonImmutable::parse($lastTeacherTap->scanned_at)->gt(now()->subSeconds(config('permissions.cooldown')));
            $member = $card?->member_id ? DB::table('members')->where('id', $card->member_id)->lockForUpdate()->first() : null;
            $permit = $member ? $this->activePermit($member->id)->lockForUpdate()->first() : null;
            $duplicate = DB::table('scan_logs')->where('station_id', $stationId)->where('uid', $uid)
                ->where('result', '!=', 'duplicate')
                ->where('scanned_at', '>', now()->subSeconds(config('permissions.cooldown')))->exists();

            $result = match (true) {
                ! $station->is_active => 'inactive_station',
                $duplicate => 'duplicate',
                ! $card => 'unknown',
                $card->status === 'lost' => 'lost',
                $card->status !== 'active' => 'inactive',
                $teacher && ! $teacher->is_active => 'teacher_inactive',
                $teacher && $desk !== 'gate' => 'teacher_gate_only',
                $teacher && $recentTeacherTap => 'duplicate',
                $teacher !== null => $lastTeacherTap?->result === 'teacher_out' ? 'teacher_in' : 'teacher_out',
                ! $member?->is_active || $member->deleted_at !== null => 'inactive',
                $desk === 'permission' && $permit !== null => 'active_permit',
                $desk === 'gate' && $permit === null => 'no_permit',
                $desk === 'gate' && in_array($permit?->status, ['out', 'overdue'], true) => 'accepted',
                default => 'pending',
            };

            $id = DB::table('scan_logs')->insertGetId([
                'card_id' => $card?->id,
                'member_id' => $member?->id,
                'teacher_id' => $teacher?->id,
                'station_id' => $stationId,
                'leave_permit_id' => $permit?->id,
                'created_by' => auth()->id(),
                'context' => $teacher && $desk === 'gate' ? 'teacher_gate' : ($desk === 'permission' ? 'permission' : ($permit && $permit->status !== 'ready' ? 'gate_in' : 'gate_out')),
                'uid' => $uid,
                'result' => $result,
                'scanned_at' => now(),
            ]);

            if ($result === 'accepted') {
                $this->returnPermit($permit, $stationId);
                $this->finishScan($id, 'accepted');
            }

            if ($station->is_active) {
                DB::table('stations')->where('id', $stationId)->update(['last_seen_at' => now()]);
            }

            return ['id' => $id, 'result' => $result];
        }, 3);
    }

    public function issue(int $scanId, int $typeId, string $due, string $note): void
    {
        Gate::authorize('permission');

        DB::transaction(function () use ($scanId, $typeId, $due, $note) {
            [$scan, $member] = $this->pendingScan($scanId, 'permission');
            $issued = CarbonImmutable::parse($scan->scanned_at, 'UTC')->setTimezone(config('permissions.timezone'));
            $type = DB::table('leave_types')->where('id', $typeId)->where('is_active', true)->lockForUpdate()->first();
            Validator::validate(
                ['type' => $type?->id, 'due' => $due, 'note' => $note],
                [
                    'type' => 'required',
                    'due' => ['required', 'date_format:Y-m-d', 'after_or_equal:'.$issued->toDateString()],
                    'note' => [Rule::requiredIf((bool) $type?->requires_note), 'string', 'max:1000'],
                ],
            );

            abort_if($this->activePermit($member->id)->lockForUpdate()->first() !== null, 409, 'Siswa masih punya izin aktif.');
            $validUntil = CarbonImmutable::parse($issued->toDateString().' '.config('permissions.cutoff'), $issued->timezone)->utc();
            abort_if($validUntil->isPast(), 409, 'Batas penerbitan hari ini sudah lewat.');

            DB::table('leave_permits')->where('member_id', $member->id)->where('status', 'ready')
                ->where('valid_until', '<=', now())->update(['status' => 'expired', 'updated_at' => now()]);

            $data = [
                'member_id' => $member->id,
                'leave_type_id' => $type->id,
                'return_due_date' => $due,
                'note' => $note ?: null,
                'issued_at' => $scan->scanned_at,
                'issued_by' => auth()->id(),
                'issued_station_id' => $scan->station_id,
                'valid_until' => $validUntil,
                'status' => 'ready',
                'created_at' => now(),
                'updated_at' => now(),
            ];
            $id = DB::table('leave_permits')->insertGetId($data);
            $this->finishScan($scan->id, 'accepted', ['leave_permit_id' => $id]);
            Audit::record('issued', 'leave_permit', $id, null, $data);
        }, 3);
    }

    public function decide(int $scanId, bool $accept, string $reason): void
    {
        Gate::authorize('gate');
        if (! $accept) {
            Validator::validate(['reason' => trim($reason)], ['reason' => 'required|string|max:255']);
        }

        DB::transaction(function () use ($scanId, $accept, $reason) {
            [$scan, $member] = $this->pendingScan($scanId, 'gate');
            $expected = $scan->context === 'gate_out' ? ['ready'] : ['out', 'overdue'];
            $permit = $this->activePermit($member->id)->where('id', $scan->leave_permit_id)
                ->whereIn('status', $expected)->lockForUpdate()->first();
            abort_unless($permit instanceof stdClass, 409, 'Izin sudah berubah. Pindai ulang kartu.');

            if (! $accept) {
                $this->finishScan($scan->id, 'guard_rejected', ['reject_reason' => trim($reason)]);
                Audit::record('guard_rejected', 'leave_permit', $permit->id, null, ['reason' => trim($reason), 'scan_id' => $scan->id]);

                return;
            }

            if ($scan->context === 'gate_out') {
                $this->changePermit($permit, [
                    'status' => 'out',
                    'exited_at' => now(),
                    'exit_by' => auth()->id(),
                    'exit_station_id' => $scan->station_id,
                ], 'out');
            } else {
                $this->returnPermit($permit, $scan->station_id);
            }

            $this->finishScan($scan->id, 'accepted');
        }, 3);
    }

    public function close(int $permitId, string $reason, bool $cancel): void
    {
        Gate::authorize('permission');
        Validator::validate(['reason' => trim($reason)], ['reason' => 'required|string|max:255']);

        DB::transaction(function () use ($permitId, $reason, $cancel) {
            $permit = DB::table('leave_permits')->find($permitId);
            abort_unless($permit instanceof stdClass, 404);
            DB::table('members')->where('id', $permit->member_id)->lockForUpdate()->first();
            $permit = $this->activePermit($permit->member_id)->where('id', $permitId)->lockForUpdate()->first();
            abort_unless($permit instanceof stdClass, 409, 'Izin sudah tidak aktif.');

            abort_unless($cancel === ($permit->status === 'ready'), 409, 'Status izin sudah berubah. Periksa kembali.');
            $this->changePermit($permit, [
                'status' => $cancel ? 'cancelled' : 'returned',
                'cancelled_by' => auth()->id(),
                'cancel_reason' => trim($reason),
                ...($cancel ? ['cancelled_at' => now()] : ['returned_at' => now(), 'return_by' => auth()->id()]),
            ], $cancel ? 'cancelled' : 'closed_manually');
        }, 3);
    }

    public function refreshStatuses(): void
    {
        DB::table('leave_permits')->where('status', 'ready')->where('valid_until', '<=', now())
            ->update(['status' => 'expired', 'updated_at' => now()]);
        DB::table('leave_permits')->where('status', 'out')
            ->where('return_due_date', '<', now(config('permissions.timezone'))->toDateString())
            ->update(['status' => 'overdue', 'updated_at' => now()]);
    }

    private function activePermit(int $memberId): Builder
    {
        return DB::table('leave_permits')->where('member_id', $memberId)
            ->where(fn (Builder $query) => $query->whereIn('status', ['out', 'overdue'])
                ->orWhere(fn (Builder $query) => $query->where('status', 'ready')->where('valid_until', '>', now())));
    }

    private function station(string $desk, int $stationId): stdClass
    {
        $station = DB::table('stations')->where('id', $stationId)->where('type', $desk)->lockForUpdate()->first();
        abort_unless($station !== null, 422, 'Pilih stasiun sesuai pos.');

        return $station;
    }

    /** @return array{stdClass, stdClass} */
    private function pendingScan(int $scanId, string $desk): array
    {
        $scans = DB::table('scan_logs')->where('id', $scanId)->where('created_by', auth()->id())
            ->whereIn('context', $desk === 'permission' ? ['permission'] : ['gate_out', 'gate_in'])
            ->where('result', 'pending');
        $scan = $scans->first();
        abort_unless($scan !== null, 409, 'Scan sudah diproses. Pindai ulang kartu.');

        $station = $this->station($desk, $scan->station_id);
        $member = DB::table('members')->where('id', $scan->member_id)->lockForUpdate()->first();
        $scan = $scans->lockForUpdate()->first();
        abort_unless($scan && $station->is_active && $member?->is_active && $member->deleted_at === null, 409, 'Scan sudah berubah. Pindai ulang kartu.');
        abort_unless(DB::table('cards')->where('id', $scan->card_id)->where('member_id', $member->id)
            ->where('uid', $scan->uid)->where('status', 'active')->lockForUpdate()->first() !== null, 409, 'Kartu tidak aktif.');

        return [$scan, $member];
    }

    /** @param array<string, mixed> $extra */
    private function finishScan(int $id, string $result, array $extra = []): void
    {
        DB::table('scan_logs')->where('id', $id)->update(['result' => $result, 'decided_at' => now(), ...$extra]);
    }

    private function returnPermit(stdClass $permit, int $stationId): void
    {
        $this->changePermit($permit, [
            'status' => 'returned',
            'returned_at' => now(),
            'return_by' => auth()->id(),
            'return_station_id' => $stationId,
        ], 'returned');
    }

    /** @param array<string, mixed> $changes */
    private function changePermit(stdClass $permit, array $changes, string $action): void
    {
        DB::table('leave_permits')->where('id', $permit->id)->update([...$changes, 'updated_at' => now()]);
        Audit::record($action, 'leave_permit', $permit->id, (array) $permit, [...(array) $permit, ...$changes]);
    }
}
