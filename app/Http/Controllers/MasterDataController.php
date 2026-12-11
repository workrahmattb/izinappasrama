<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Audit;
use App\Services\PermitDesk;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class MasterDataController extends Controller
{
    private const ROLES = [
        'member' => 'Siswa',
        'permission_admin' => 'Admin Perizinan',
        'guard' => 'Satpam',
        'operator' => 'Operator',
        'admin' => 'Admin',
    ];

    public const SECTIONS = [
        'members' => 'Siswa',
        'dorms' => 'Asrama',
        'teachers' => 'Guru',
        'cards' => 'Kartu RFID',
        'stations' => 'Stasiun',
        'leave_types' => 'Jenis izin',
        'users' => 'Pengguna',
        'audit_logs' => 'Audit log',
    ];

    public function index(Request $request, string $section): View
    {
        $query = $this->query($section);
        $search = $request->validate(['q' => 'nullable|string|max:100'])['q'] ?? null;
        if (filled($search)) {
            $term = '%'.$search.'%';
            match ($section) {
                'members' => $query->where(fn (Builder $q) => $q->whereLike('name', $term)->orWhereLike('member_code', $term)),
                'teachers' => $query->where(fn (Builder $q) => $q->whereLike('name', $term)->orWhereLike('employee_code', $term)),
                'cards' => $query->whereLike('uid', $term),
                'audit_logs' => $query->whereLike('action', $term),
                'users' => $query->where(fn (Builder $q) => $q->whereLike('name', $term)->orWhereLike('email', $term)),
                default => $query->whereLike('name', $term),
            };
        }

        $editing = $request->integer('edit') && $section !== 'audit_logs'
            ? $this->query($section)->where('id', $request->integer('edit'))->first()
            : null;
        $fields = $section === 'audit_logs' ? [] : $this->fields($section);

        return view('master.index', [
            'sections' => self::SECTIONS,
            'section' => $section,
            'rows' => $query->orderByDesc('id')->paginate(15)->appends(['q' => $search]),
            'search' => $search,
            'fields' => $fields,
            'editing' => $editing,
        ]);
    }

    public function save(Request $request, string $section, ?int $id = null): RedirectResponse
    {
        $query = $this->query($section);
        abort_if($section === 'audit_logs', 403);
        $before = $id ? (clone $query)->where('id', $id)->first() : null;
        abort_if($id && ! $before, 404);

        if ($section === 'cards' && is_string($request->input('uid'))) {
            $request->merge(['uid' => PermitDesk::uid($request->input('uid'))]);
        }

        if ($section === 'users' && is_string($request->input('email'))) {
            $request->merge(['email' => strtolower($request->input('email'))]);
        }

        $data = $request->validate($this->rules($section, $id, $before->role ?? null));
        $photo = $section === 'members' ? $request->file('photo')?->store('student-photos', 'local') : null;
        unset($data['photo']);

        if ($section === 'cards') {
            $data['member_id'] ??= null;
            $data['teacher_id'] ??= null;
        }

        if ($section === 'users') {
            abort_if($id === $request->user()->id && $data['role'] !== $request->user()->role, 422, 'Peran administrator sendiri tidak dapat diubah.');
            if ($data['role'] !== 'member') {
                $data['member_id'] = null;
            }
            if (filled($data['password'] ?? null)) {
                $data['password'] = Hash::make($data['password']);
            } else {
                unset($data['password']);
            }
            if (! $id || $before->email !== $data['email']) {
                $data['email_verified_at'] = now();
            }
        }

        if ($photo) {
            $data['photo_path'] = $photo;
        }
        if (in_array($section, ['members', 'teachers', 'cards', 'stations', 'users'], true)) {
            $data['updated_at'] = now();
            if (! $id) {
                $data['created_at'] = now();
            }
        }
        if ($section === 'cards' && ! $id) {
            $data['registered_by'] = $request->user()->id;
        }

        try {
            DB::transaction(function () use ($query, $section, $id, $data) {
                $before = $id ? (clone $query)->where('id', $id)->lockForUpdate()->first() : null;
                abort_if($id && ! $before, 404);
                if ($section === 'users' && $before?->role === 'super_admin') {
                    abort_unless($data['role'] === 'super_admin', 409);
                }

                if ($id) {
                    (clone $query)->where('id', $id)->update($data);
                } else {
                    $id = $query->insertGetId($data);
                }
                Audit::record($before ? 'updated' : 'created', $section, $id, $before ? $this->auditable($before) : null, $this->auditable($query->where('id', $id)->first()));
            });
        } catch (Throwable $exception) {
            if ($photo) {
                Storage::disk('local')->delete($photo);
            }
            throw $exception;
        }

        return to_route('master.index', [$section, ...$request->only('q')])->with('status', 'Data tersimpan.');
    }

    public function remove(Request $request, string $section, int $id): RedirectResponse
    {
        $query = $this->query($section)->where('id', $id);
        abort_if($section === 'audit_logs', 403);

        if ($section === 'members') {
            return $this->removeStudent($request, $id);
        }

        $linkedMessage = 'Data masih terhubung dengan data lain atau riwayat operasional.';
        try {
            DB::transaction(function () use ($query, $section, $id, $request, $linkedMessage) {
                $before = $query->lockForUpdate()->first();
                abort_unless($before !== null, 404);

                if ($section === 'users') {
                    abort_if($before->role === 'super_admin' || $id === $request->user()->id, 403);

                    foreach (['audit_logs' => 'user_id', 'scan_logs' => 'created_by', 'cards' => 'registered_by'] as $table => $column) {
                        if (DB::table($table)->where($column, $id)->exists()) {
                            throw ValidationException::withMessages(['delete' => $linkedMessage]);
                        }
                    }
                }

                $query->delete();
                Audit::record('deleted', $section, $id, $this->auditable($before), null);
            }, 3);
        } catch (QueryException $exception) {
            $driverCode = (int) ($exception->errorInfo[1] ?? 0);
            if ($driverCode === 1451 || $exception->getCode() === '23503'
                || ($driverCode === 19 && str_contains($exception->errorInfo[2] ?? '', 'FOREIGN KEY constraint failed'))) {
                throw ValidationException::withMessages(['delete' => $linkedMessage]);
            }

            throw $exception;
        }

        return to_route('master.index', [$section, ...$request->only('q')])->with('status', 'Data dihapus.');
    }

    public function removeStudent(Request $request, int $member): RedirectResponse
    {
        DB::transaction(function () use ($member) {
            $query = $this->query('members')->where('id', $member);
            $before = $query->lockForUpdate()->first();
            abort_unless($before !== null, 404);
            $active = DB::table('leave_permits')->where('member_id', $member)
                ->where(fn (Builder $q) => $q->whereIn('status', ['out', 'overdue'])
                    ->orWhere(fn (Builder $q) => $q->where('status', 'ready')->where('valid_until', '>', now())))->exists();
            if ($active) {
                throw ValidationException::withMessages(['member' => 'Selesaikan izin aktif sebelum menghapus siswa.']);
            }
            $changes = ['deleted_at' => now(), 'is_active' => false, 'updated_at' => now()];
            $query->update($changes);
            Audit::record('deleted', 'members', $member, (array) $before, [...(array) $before, ...$changes]);
        });

        return to_route('master.index', ['members', ...$request->only('q')])->with('status', 'Siswa dihapus dari daftar aktif.');
    }

    public function photo(int $member): StreamedResponse
    {
        abort_unless(Gate::any(['manage-master', 'permission', 'gate']), 403);
        $path = DB::table('members')->where('id', $member)->value('photo_path');
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, ['Cache-Control' => 'private, no-store']);
    }

    private function query(string $section): Builder
    {
        Gate::authorize('manage-master');
        abort_unless(isset(self::SECTIONS[$section]), 404);

        return DB::table($section)
            ->when($section === 'members', fn (Builder $q) => $q->whereNull('deleted_at'))
            ->when($section === 'users' && auth()->user()?->role !== 'super_admin',
                fn (Builder $q) => $q->where('role', '!=', 'super_admin'));
    }

    /** @return array<string, mixed> */
    private function rules(string $section, ?int $id, ?string $role): array
    {
        $name = ['required', 'string', 'max:255'];
        $active = 'required|boolean';
        $member = Rule::exists('members', 'id')->whereNull('deleted_at');

        return match ($section) {
            'members' => [
                'name' => $name, 'member_code' => ['required', 'string', 'max:100', Rule::unique('members')->ignore($id)],
                'dorm_id' => 'required|exists:dorms,id', 'class_name' => 'nullable|string|max:100',
                'phone' => 'nullable|string|max:50', 'email' => 'nullable|email|max:255', 'notes' => 'nullable|string|max:255',
                'is_active' => $active, 'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            ],
            'teachers' => [
                'name' => $name,
                'employee_code' => ['nullable', 'string', 'max:100', Rule::unique('teachers')->ignore($id)],
                'email' => 'nullable|email|max:255',
                'is_active' => $active,
            ],
            'dorms' => ['name' => [...$name, Rule::unique('dorms')->ignore($id)], 'notes' => 'nullable|string|max:255'],
            'cards' => [
                'member_id' => ['nullable', 'required_without:teacher_id', 'prohibits:teacher_id', $member],
                'teacher_id' => ['nullable', 'required_without:member_id', 'prohibits:member_id', Rule::exists('teachers', 'id')],
                'uid' => ['required', 'regex:/\A[0-9A-F]{1,64}\z/', Rule::unique('cards')->ignore($id)],
                'status' => 'required|in:active,inactive,lost',
            ],
            'stations' => [
                'name' => [...$name, Rule::unique('stations')->ignore($id)], 'location' => 'nullable|string|max:255',
                'type' => 'required|in:permission,gate,attendance_in,attendance_out,attendance_both', 'is_active' => $active,
            ],
            'leave_types' => [
                'name' => [...$name, Rule::unique('leave_types')->ignore($id)], 'requires_note' => $active, 'is_active' => $active,
            ],
            'users' => [
                'name' => $name, 'email' => ['required', 'email', 'max:255', Rule::unique(User::class)->ignore($id)],
                'role' => ['required', Rule::in($role === 'super_admin' ? ['super_admin'] : array_keys(self::ROLES))],
                'member_id' => ['exclude_unless:role,member', 'required', $member, Rule::unique('users')->ignore($id)],
                'password' => [$id ? 'nullable' : 'required', 'confirmed', Password::min(12)],
            ],
            default => abort(404),
        };
    }

    /** @return array<string, array<int, mixed>> */
    private function fields(string $section): array
    {
        $active = ['Status', 'select', [1 => 'Aktif', 0 => 'Nonaktif']];
        $members = in_array($section, ['users', 'cards'], true)
            ? DB::table('members')->whereNull('deleted_at')->orderBy('name')->pluck('name', 'id')->all()
            : [];

        return match ($section) {
            'members' => [
                'name' => ['Nama'], 'member_code' => ['NIS'], 'dorm_id' => ['Asrama', 'select', DB::table('dorms')->orderBy('name')->pluck('name', 'id')->all()],
                'class_name' => ['Kelas'], 'phone' => ['Telepon', 'tel'], 'email' => ['Email', 'email'], 'notes' => ['Catatan'],
                'photo' => ['Foto siswa', 'file'], 'is_active' => $active,
            ],
            'teachers' => ['name' => ['Nama guru'], 'employee_code' => ['NIP'], 'email' => ['Email', 'email'], 'is_active' => $active],
            'dorms' => ['name' => ['Nama asrama'], 'notes' => ['Catatan']],
            'cards' => ['uid' => ['UID kartu', 'rfid'], 'member_id' => ['Siswa', 'select', ['' => 'Pilih jika kartu siswa'] + $members],
                'teacher_id' => ['Guru', 'select', ['' => 'Pilih jika kartu guru'] + DB::table('teachers')->orderBy('name')->pluck('name', 'id')->all()],
                'status' => ['Status', 'select', ['active' => 'Aktif', 'inactive' => 'Nonaktif', 'lost' => 'Hilang']]],
            'stations' => [
                'name' => ['Nama stasiun'], 'location' => ['Lokasi'],
                'type' => ['Tipe', 'select', ['permission' => 'Perizinan', 'gate' => 'Gerbang', 'attendance_in' => 'Absensi masuk', 'attendance_out' => 'Absensi keluar', 'attendance_both' => 'Absensi masuk dan keluar']],
                'is_active' => $active,
            ],
            'leave_types' => ['name' => ['Nama jenis izin'], 'requires_note' => ['Catatan', 'select', [0 => 'Opsional', 1 => 'Wajib']], 'is_active' => $active],
            'users' => [
                'name' => ['Nama'], 'email' => ['Email', 'email'],
                'role' => ['Peran', 'select', self::ROLES],
                'member_id' => ['Siswa (khusus akun siswa)', 'select', ['' => 'Pilih siswa'] + $members],
                'password' => ['Password', 'password'], 'password_confirmation' => ['Ulangi password', 'password'],
            ],
            default => abort(404),
        };
    }

    /** @return array<string, mixed> */
    private function auditable(?object $row): array
    {
        return array_diff_key((array) $row, array_flip(['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes']));
    }
}
