<?php

use App\Services\PermitDesk;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Symfony\Component\HttpKernel\Exception\HttpException;

new class extends Component {
    #[Locked]
    public string $desk;
    #[Locked]
    public ?int $scanId = null;
    #[Locked]
    public string $result = '';
    public int $stationId = 0;
    public int $type = 0;
    public string $due = '';
    public string $note = '';
    public string $reason = '';

    public function mount(string $desk = 'permission'): void
    {
        $this->desk = $desk;
        Gate::authorize($this->desk);

        $this->stationId = (int) DB::table('stations')
            ->where('type', $this->desk)
            ->where('is_active', true)
            ->orderBy('id')
            ->value('id');
    }

    public function heartbeat(): void
    {
        Gate::authorize($this->desk);
        DB::table('stations')->where('id', $this->stationId)->where('type', $this->desk)
            ->where('is_active', true)->update(['last_seen_at' => now()]);
    }

    public function scan(string $uid, PermitDesk $service): void
    {
        Gate::authorize($this->desk);
        if ($this->result === 'pending') {
            return;
        }

        $this->resetValidation();
        try {
            ['id' => $this->scanId, 'result' => $this->result] = $service->scan($this->desk, $this->stationId, $uid);
        } catch (HttpException $exception) {
            $this->reset('scanId');
            $this->result = $exception->getStatusCode() === 429 ? 'rate_limit' : 'station_required';
        }
        $this->reset('type', 'note', 'reason');
        $this->due = now(config('permissions.timezone'))->toDateString();
        if ($this->result !== 'pending') {
            $this->dispatch('scan-tone', result: $this->result);
        }
    }

    public function issue(PermitDesk $service): void
    {
        Gate::authorize('permission');
        abort_unless($this->desk === 'permission' && $this->result === 'pending' && $this->scanId, 409);
        $this->finish(fn () => $service->issue($this->scanId, $this->type, $this->due, trim($this->note)), 'issued');
    }

    public function decide(bool $accept, PermitDesk $service): void
    {
        Gate::authorize('gate');
        abort_unless($this->desk === 'gate' && $this->result === 'pending' && $this->scanId, 409);
        $this->finish(fn () => $service->decide($this->scanId, $accept, $this->reason), $accept ? 'accepted' : 'guard_rejected');
    }

    public function resetIssue(): void
    {
        Gate::authorize('permission');
        abort_unless($this->desk === 'permission', 403);
        DB::table('scan_logs')->where('id', $this->scanId)->where('created_by', auth()->id())
            ->where('context', 'permission')->where('result', 'pending')->update(['result' => 'abandoned', 'decided_at' => now()]);
        $this->reset('scanId', 'result');
        $this->resetValidation();
    }

    private function finish(Closure $action, string $result): void
    {
        try {
            $action();
            $this->result = $result;
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }
            $this->result = 'stale';
            $this->addError('scan', $exception->getMessage());
        }
        $this->dispatch('scan-tone', result: $this->result);
    }

    public function rendering($view): void
    {
        Gate::authorize($this->desk);
        $view->with([
            'stations' => DB::table('stations')->where('type', $this->desk)->where('is_active', true)->orderBy('name')->get(),
            'types' => $this->desk === 'permission' ? DB::table('leave_types')->where('is_active', true)->orderBy('name')->get() : [],
            'teacherName' => $this->scanId && in_array($this->result, ['teacher_out', 'teacher_in'], true)
                ? DB::table('scan_logs')->join('teachers', 'teachers.id', '=', 'scan_logs.teacher_id')
                    ->where('scan_logs.id', $this->scanId)->where('scan_logs.created_by', auth()->id())->value('teachers.name')
                : null,
            'student' => $this->scanId && in_array($this->result, ['pending', 'issued', 'accepted', 'guard_rejected'], true)
                ? DB::table('scan_logs as s')->join('members as m', 'm.id', '=', 's.member_id')
                    ->join('dorms as d', 'd.id', '=', 'm.dorm_id')
                    ->leftJoin('leave_permits as p', 'p.id', '=', 's.leave_permit_id')
                    ->leftJoin('leave_types as t', 't.id', '=', 'p.leave_type_id')
                    ->where('s.id', $this->scanId)->where('s.created_by', auth()->id())
                    ->first(['m.id', 'm.name', 'm.class_name', 'm.photo_path', 'd.name as dorm', 's.context', 't.name as type', 'p.return_due_date'])
                : null,
        ]);
    }
};
?>

<div class="izin-page" wire:poll.visible.60s="heartbeat"
    x-data="permitScanner(@js($desk))"
    x-on:click="if (!$event.target.closest('button, input, select, textarea, a, label')) focusScanner()"
    x-on:scan-tone.window="play($event.detail.result); rejecting = false; ignoreScanEnter = false; $nextTick(() => focusScanner())"
    x-on:keydown.escape.window="if ($wire.desk === 'gate' && $wire.result === 'pending') { rejecting = true; $nextTick(() => $refs.reason?.focus()) }"
    x-on:keydown.window.capture="gateShortcut($event)">
    <header class="flex flex-wrap items-end justify-between gap-3">
        <div>
            <h1>{{ $desk === 'gate' ? 'Scan Gerbang' : 'Buat Izin Keluar' }}</h1>
        </div>
        <flux:button type="button" x-on:click="enableSound()" x-bind:aria-pressed="sound"><span x-text="sound ? 'Suara aktif' : 'Aktifkan suara'">Aktifkan suara</span></flux:button>
    </header>

    @php
        $pending = $result === 'pending' && $student;
        $returning = $student?->context === 'gate_in';
        $stationName = $stations->firstWhere('id', $stationId)?->name;
        $messages = [
            'teacher_out' => $teacherName.' · Keluar tercatat',
            'teacher_in' => $teacherName.' · Masuk tercatat',
            'teacher_inactive' => 'Guru nonaktif',
            'teacher_gate_only' => 'Kartu guru hanya dipakai di pos satpam',
            'issued' => 'Izin tersimpan · Siap keluar', 'accepted' => ($student?->context === 'gate_in' ? 'Siswa sudah kembali' : 'Siswa sudah keluar'),
            'guard_rejected' => 'Penolakan tercatat', 'unknown' => 'Kartu tidak dikenal', 'lost' => 'Kartu dilaporkan hilang',
            'inactive' => 'Kartu atau siswa nonaktif', 'inactive_station' => 'Stasiun nonaktif', 'no_permit' => 'Siswa belum minta izin',
            'active_permit' => 'Siswa masih punya izin aktif', 'duplicate' => 'Scan duplikat', 'station_required' => 'Pilih stasiun yang aktif',
            'rate_limit' => 'Terlalu banyak scan. Coba lagi sebentar.', 'stale' => 'Pindai ulang kartu',
        ];
    @endphp
    @isset($messages[$result])
        <div role="status" class="izin-feedback flex items-center gap-2" data-result="{{ $result }}">
            @if (in_array($result, ['issued', 'accepted', 'teacher_out', 'teacher_in'], true))
                <flux:icon.check-circle variant="mini" aria-hidden="true" />
            @else
                <flux:icon.exclamation-circle variant="mini" aria-hidden="true" />
            @endif
            {{ $messages[$result] }}
        </div>
    @endisset
    @error('scan') <p role="alert" class="izin-error">{{ $message }}</p> @enderror

    @if ($student)
        <section wire:key="scanned-student" class="izin-panel space-y-4" aria-labelledby="scanned-student-name">
            @if ($pending)
                <div class="flex flex-wrap items-center justify-between gap-x-3 gap-y-1 border-b border-zinc-200 pb-3 dark:border-zinc-700">
                    <p class="text-sm font-semibold text-accent-content">{{ $desk === 'gate' ? ($returning ? 'Konfirmasi kembali' : 'Konfirmasi keluar') : 'Izin baru' }}</p>
                    @if ($stationName)
                        <p class="izin-muted">{{ $stationName }}</p>
                    @endif
                </div>
            @endif
            <div class="flex flex-wrap items-center gap-4">
                @if ($student->photo_path)
                    <img src="{{ route('members.photo', $student->id) }}" alt="Foto {{ $student->name }}" class="size-16 shrink-0 rounded-xl object-cover">
                @else
                    <div class="grid size-16 shrink-0 place-items-center rounded-xl bg-zinc-100 p-1 text-center text-xs text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">Foto belum ada</div>
                @endif
                <div class="min-w-0 flex-1">
                    <h2 id="scanned-student-name" class="wrap-anywhere text-xl font-semibold">{{ $student->name }}</h2>
                    <p class="izin-muted mt-1">{{ $student->dorm }}{{ $student->class_name ? ' · '.$student->class_name : '' }}</p>
                    @if ($student->type)
                        <p class="mt-3 font-medium">{{ $student->type }} · Kembali {{ \Carbon\CarbonImmutable::parse($student->return_due_date)->locale('id')->translatedFormat('j F Y') }}</p>
                    @endif
                </div>
            </div>

            @if ($result === 'pending' && $desk === 'permission')
                <form wire:submit="issue" class="space-y-4">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select label="Jenis izin" wire:model="type" required>
                            <option value="0">Pilih jenis izin</option>
                            @foreach ($types as $item)
                                <option value="{{ $item->id }}">{{ $item->name }}{{ $item->requires_note ? ' · wajib catatan' : '' }}</option>
                            @endforeach
                        </flux:select>
                        <flux:input label="Tanggal harus kembali" type="date" wire:model="due" required />
                    </div>
                    <flux:textarea label="Catatan" wire:model="note" maxlength="1000" />
                    <div class="izin-actions">
                        <flux:button type="submit" variant="primary">Simpan izin</flux:button>
                        <flux:button type="button" wire:click="resetIssue">Scan ulang</flux:button>
                    </div>
                </form>
            @elseif ($result === 'pending')
                <div class="grid grid-cols-2 gap-2" x-show="!rejecting">
                    <flux:button type="button" variant="primary" x-ref="accept" wire:click="decide(true)" wire:loading.attr="disabled">{{ $returning ? 'Catat kembali' : 'Catat keluar' }}</flux:button>
                    <flux:button type="button" x-on:click="rejecting = true; $nextTick(() => $refs.reason.focus())">Tolak</flux:button>
                </div>
                <form wire:submit="decide(false)" x-show="rejecting" x-cloak class="space-y-4">
                    <flux:input label="Alasan penolakan" x-ref="reason" wire:model="reason" maxlength="255" required />
                    <div class="izin-actions">
                        <flux:button type="submit" variant="danger">Catat penolakan</flux:button>
                        <flux:button type="button" x-on:click="rejecting = false">Kembali</flux:button>
                    </div>
                </form>
            @endif
        </section>
    @endif
    @unless ($pending)
        <div wire:key="scanner-controls" class="izin-panel space-y-4">
            <form x-on:submit.prevent="submitScan()" class="relative grid justify-items-center gap-3 rounded-xl bg-zinc-50 px-4 py-8 text-center dark:bg-zinc-800/60">
                <input x-ref="uid" x-model="uid" type="text" tabindex="-1" inputmode="none" maxlength="64"
                    autocomplete="off" aria-label="Pembaca kartu RFID" x-bind:readonly="busy"
                    x-on:keydown.enter.prevent="submitScan()" class="sr-only">
                <div class="relative grid size-16 place-items-center rounded-2xl bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200" aria-hidden="true">
                    <flux:icon.credit-card class="size-8" />
                    <flux:icon.signal class="absolute -top-2 -right-2 size-6 rounded-full bg-zinc-50 p-1 dark:bg-zinc-800" />
                </div>
                <div class="space-y-1">
                    <h2 class="text-xl font-semibold tracking-tight">Tempelkan kartu</h2>
                    <p class="izin-muted">Dekatkan kartu RFID ke reader.</p>
                </div>
                <p class="izin-muted inline-flex items-center gap-2" role="status">
                    <span aria-hidden="true" class="size-2 rounded-full bg-zinc-400" x-bind:class="$wire.stationId && !busy && 'bg-emerald-600'"></span>
                    <span x-data="{ unavailableMessage: @js($desk === 'gate' ? 'Tidak ada pos satpam aktif' : 'Tidak ada meja perizinan aktif') }"
                        x-text="busy ? 'Memeriksa kartu…' : ($wire.stationId ? 'Siap membaca kartu' : unavailableMessage)"></span>
                </p>
            </form>
            @error('uid') <p role="alert" class="izin-error">{{ $message }}</p> @enderror
        </div>
    @endunless
</div>
