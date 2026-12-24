@php
    [$entity, $identity, $columns, $hint] = match ($section) {
        'members' => ['siswa', 'Nama siswa', ['NIS', 'Asrama', 'Status'], 'Nama atau NIS'],
        'teachers' => ['guru', 'Nama guru', ['NIP', 'Email', 'Status'], 'Nama atau NIP'],
        'dorms' => ['asrama', 'Nama asrama', ['Catatan'], 'Nama asrama'],
        'cards' => ['kartu RFID', 'UID kartu', ['Pemilik', 'Status'], 'UID kartu'],
        'stations' => ['stasiun', 'Nama stasiun', ['Tipe', 'Terakhir aktif', 'Status'], 'Nama stasiun'],
        'leave_types' => ['jenis izin', 'Nama jenis izin', ['Catatan', 'Status'], 'Nama jenis izin'],
        'users' => ['pengguna', 'Pengguna', ['Email', 'Peran'], 'Nama atau email'],
        'audit_logs' => ['audit log', 'Aktivitas', ['Objek', 'Waktu'], 'Aksi dalam log'],
    };
    $base = array_filter(['q' => $search], fn ($value) => filled($value));
    $indexUrl = route('master.index', [$section, ...$base]);
    $createUrl = route('master.index', [$section, ...$base, 'create' => 1]);
    $showForm = $fields && ($editing || request()->boolean('create') || $errors->any() && old() !== []);
    $cardOwner = $section === 'cards'
        ? (($editing ? $editing->teacher_id : request()->query('owner') === 'teacher') ? 'teacher_id' : 'member_id')
        : null;
    $cardOwnerLabel = $cardOwner === 'teacher_id' ? 'guru' : 'siswa';
    $scanMode = $section === 'cards' && request()->boolean('scan') && ! $editing && ! request()->boolean('create');
    $createLabel = $section === 'cards' ? 'Daftarkan kartu '.$cardOwnerLabel : 'Tambah '.$entity;
@endphp

<x-layouts::app :title="$sections[$section]">
    <div class="admin-workspace">
        @if ($showForm && ($section !== 'cards' || $editing))
            @include('master.form')
        @else
            <header class="admin-page-heading">
                <div class="min-w-0">
                    <h1>{{ $sections[$section] }}</h1>
                    <p>{{ number_format($rows->total(), 0, ',', '.') }} {{ filled($search) ? 'hasil pencarian' : match ($section) { 'audit_logs' => 'aktivitas', 'cards' => 'kartu terdaftar', default => 'data' } }}</p>
                </div>
                @if ($section === 'cards')
                    @unless ($showForm || $scanMode)
                        <div class="flex flex-wrap gap-2">
                            <flux:button :href="route('master.index', [$section, ...$base, 'create' => 1, 'owner' => 'student'])"
                                variant="primary" wire:navigate icon="plus">
                                Daftarkan kartu
                            </flux:button>
                            <flux:button :href="route('master.index', [$section, ...$base, 'scan' => 1])"
                                variant="primary" wire:navigate icon="credit-card">
                                Scan Kartu
                            </flux:button>
                        </div>
                    @endunless
                @elseif ($fields)
                    <flux:button :href="$createUrl" wire:navigate variant="primary" icon="plus">{{ $createLabel }}</flux:button>
                @endif
            </header>

            @if (session('status'))
                <div class="admin-message" role="status">
                    <flux:icon.check-circle variant="mini" aria-hidden="true" /> {{ session('status') }}
                </div>
            @endif
            @if ($scanMode)
                @include('master.card-scan')
            @elseif ($section === 'cards' && $showForm)
                @include('master.form', ['inlineCardRegistration' => true])
            @elseif ($errors->any())
                <p class="admin-message text-red-700 dark:text-red-300" role="alert">{{ $errors->first() }}</p>
            @endif

            <section class="admin-surface" aria-label="Daftar {{ $entity }}">
                <form method="GET" action="{{ route('master.index', $section) }}" role="search" class="admin-toolbar">
                    <div class="w-full min-w-0 sm:max-w-xs">
                        <flux:input icon="magnifying-glass" aria-label="Cari {{ $entity }}" name="q" :value="$search" :placeholder="$hint" maxlength="100" />
                    </div>
                    <flux:button type="submit">Cari</flux:button>
                    @if (filled($search))
                        <flux:button :href="route('master.index', $section)" variant="ghost" wire:navigate>Reset</flux:button>
                    @endif
                </form>

                <table class="admin-table">
                    <thead>
                        <tr>
                            <th scope="col">{{ $identity }}</th>
                            @foreach ($columns as $column)
                                <th class="hidden md:table-cell" scope="col">{{ $column }}</th>
                            @endforeach
                            <th scope="col" class="text-right"><span class="sr-only">Tindakan</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($rows as $row)
                            @php
                                $title = $row->name ?? $row->uid ?? $row->action;
                                $status = match ($section) {
                                    'members', 'teachers', 'stations', 'leave_types' => $row->is_active ? 'Aktif' : 'Nonaktif',
                                    'cards' => $fields['status'][2][$row->status],
                                    default => null,
                                };
                                $details = match ($section) {
                                    'members' => [$row->member_code, $fields['dorm_id'][2][$row->dorm_id] ?? '—'],
                                    'teachers' => [$row->employee_code, $row->email],
                                    'dorms' => [$row->notes],
                                    'cards' => [$row->teacher_id
                                        ? ($fields['teacher_id'][2][$row->teacher_id] ?? 'Guru').' · Guru'
                                        : ($fields['member_id'][2][$row->member_id] ?? 'Siswa diarsipkan').' · Siswa'],
                                    'stations' => [
                                        $fields['type'][2][$row->type],
                                        $row->last_seen_at ? \Carbon\CarbonImmutable::parse($row->last_seen_at, 'UTC')->setTimezone(config('permissions.timezone'))->format('d/m/Y H:i').' WIB' : 'Belum terlihat',
                                    ],
                                    'leave_types' => [$row->requires_note ? 'Wajib' : 'Opsional'],
                                    'users' => [$row->email, $row->role === 'super_admin' ? 'Super Admin' : ($fields['role'][2][$row->role] ?? $row->role)],
                                    'audit_logs' => [
                                        ($sections[$row->auditable_type] ?? $row->auditable_type).' #'.$row->auditable_id,
                                        \Carbon\CarbonImmutable::parse($row->created_at, 'UTC')->setTimezone(config('permissions.timezone'))->format('d/m/Y H:i').' WIB',
                                    ],
                                };
                            @endphp
                            <tr>
                                <th scope="row" class="w-full md:w-auto">
                                    <div class="flex items-center gap-3">
                                        @if ($section === 'members' || $section === 'users')
                                            @if ($section === 'members' && $row->photo_path)
                                                <img src="{{ route('members.photo', $row->id) }}" alt="" loading="lazy" class="size-9 shrink-0 rounded-full object-cover">
                                            @else
                                                <span class="admin-avatar" aria-hidden="true">{{ \Illuminate\Support\Str::initials($title, true) }}</span>
                                            @endif
                                        @endif
                                        <div class="min-w-0">
                                            <span @class(['block wrap-anywhere font-semibold', 'font-mono tracking-tight' => $section === 'cards'])>{{ $title }}</span>
                                            @if ($section === 'stations' && $row->location)
                                                <span class="block wrap-anywhere text-xs font-normal text-zinc-600 dark:text-zinc-400">{{ $row->location }}</span>
                                            @endif
                                            <span class="block wrap-anywhere text-xs leading-relaxed font-normal text-zinc-600 md:hidden dark:text-zinc-400">
                                                {{ implode(' · ', array_filter([...$details, $status], fn ($value) => filled($value))) }}
                                            </span>
                                        </div>
                                    </div>
                                </th>
                                @foreach ($details as $detail)
                                    <td class="hidden wrap-anywhere md:table-cell">{{ filled($detail) ? $detail : '—' }}</td>
                                @endforeach
                                @if ($status)
                                    <td class="hidden md:table-cell">
                                        <flux:badge size="sm" :color="match ($status) { 'Aktif' => 'green', 'Hilang' => 'amber', default => 'zinc' }">{{ $status }}</flux:badge>
                                    </td>
                                @endif
                                <td class="w-px text-right">
                                    @if ($section === 'audit_logs')
                                        <flux:modal.trigger :name="'audit-'.$row->id">
                                            <flux:button variant="ghost" :aria-label="'Detail '.$title.' #'.$row->id">Detail</flux:button>
                                        </flux:modal.trigger>
                                        <flux:modal :name="'audit-'.$row->id" class="w-full max-w-lg text-start">
                                            <div class="space-y-5">
                                                <flux:heading size="lg">{{ $title }}</flux:heading>
                                                <flux:text>{{ implode(' · ', $details) }} · Pengguna #{{ $row->user_id ?? '—' }} · {{ $row->ip_address ?? '—' }}</flux:text>
                                                @foreach (['Sebelum' => $row->old_values, 'Sesudah' => $row->new_values] as $label => $value)
                                                    <div class="space-y-2">
                                                        <p class="font-medium">{{ $label }}</p>
                                                        <pre class="rounded-xl bg-zinc-100 p-3 text-xs wrap-anywhere whitespace-pre-wrap dark:bg-zinc-800">{{ $value ? json_encode(json_decode($value), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) : '—' }}</pre>
                                                    </div>
                                                @endforeach
                                            </div>
                                        </flux:modal>
                                    @else
                                        <div class="flex flex-wrap justify-end gap-x-1">
                                            <flux:button :href="route('master.index', [$section, ...$base, 'edit' => $row->id])" wire:navigate variant="ghost" :aria-label="'Edit '.$title">Edit</flux:button>
                                            @unless ($section === 'users' && ($row->role === 'super_admin' || $row->id === auth()->id()))
                                                @php
                                                    $operation = $section === 'members' ? 'Arsipkan' : 'Hapus';
                                                    $dialog = 'remove-'.$section.'-'.$row->id;
                                                @endphp
                                                <flux:modal.trigger :name="$dialog">
                                                    <flux:button type="button" variant="ghost" :aria-label="$operation.' '.$title" class="text-red-700 dark:text-red-300">{{ $operation }}</flux:button>
                                                </flux:modal.trigger>
                                                <flux:modal :name="$dialog" class="w-full max-w-md text-start">
                                                    <form method="POST" action="{{ route('master.remove', [$section, $row->id, ...$base]) }}" class="space-y-4">
                                                        @csrf
                                                        @method('DELETE')
                                                        <flux:heading size="lg">{{ $operation }} {{ $title }}?</flux:heading>
                                                        <flux:text>{{ $section === 'members'
                                                            ? 'Siswa dikeluarkan dari daftar aktif. Riwayat izin tetap tersimpan.'
                                                            : 'Data akan dihapus permanen bila tidak terhubung dengan data lain atau riwayat.' }}</flux:text>
                                                        <div class="flex flex-wrap justify-end gap-2">
                                                            <flux:modal.close><flux:button type="button">Batal</flux:button></flux:modal.close>
                                                            <flux:button type="submit" variant="danger">{{ $operation.' '.$entity }}</flux:button>
                                                        </div>
                                                    </form>
                                                </flux:modal>
                                            @endunless
                                        </div>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ count($columns) + 2 }}" class="text-center">
                                    <div class="grid justify-items-center gap-2 py-8">
                                        <flux:icon.inbox aria-hidden="true" class="text-zinc-500" />
                                        <p class="font-semibold text-zinc-900 dark:text-zinc-50">{{ filled($search) ? 'Tidak ada hasil' : 'Belum ada '.$entity }}</p>
                                        @if (filled($search))
                                            <span class="text-sm text-zinc-600 dark:text-zinc-400">Coba kata kunci lain atau reset pencarian.</span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                @if ($rows->hasPages())
                    <div class="border-t border-zinc-200 px-4 py-3 dark:border-zinc-800">{{ $rows->links() }}</div>
                @endif
            </section>
        @endif
    </div>
</x-layouts::app>
