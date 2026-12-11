@php
    $master = \App\Http\Controllers\MasterDataController::SECTIONS;
    $groups = [
        'Ruang kerja' => [
            ['dashboard', 'Ringkasan', 'squares-2x2'],
            ['permits.create', 'Buat izin', 'document-plus'],
            ['permits.history', 'Daftar izin', 'clipboard-document-list'],
        ],
        'Gerbang' => [
            ['permits.gate', 'Scan gerbang', 'qr-code'],
            ['permits.ready', 'Siap keluar', 'ticket'],
            ['permits.outside', 'Sedang di luar', 'arrow-right-start-on-rectangle'],
        ],
        'Data master' => [
            ['master.index', $master['members'], 'academic-cap', 'members'],
            ['master.index', $master['teachers'], 'identification', 'teachers'],
            ['master.index', $master['dorms'], 'building-office', 'dorms'],
            ['master.index', $master['cards'], 'credit-card', 'cards'],
            ['master.index', $master['stations'], 'map-pin', 'stations'],
            ['master.index', $master['leave_types'], 'tag', 'leave_types'],
        ],
        'Akses & aktivitas' => [
            ['master.index', $master['users'], 'users', 'users'],
            ['master.index', $master['audit_logs'], 'clock', 'audit_logs'],
        ],
    ];
@endphp

<flux:sidebar.nav aria-label="Navigasi administrasi" class="gap-4">
    @foreach ($groups as $heading => $items)
        <div>
            <p class="px-2.5 pb-1 text-xs leading-5 font-semibold tracking-wide text-zinc-600 dark:text-zinc-400">{{ $heading }}</p>
            <ul class="grid gap-0.5">
                @foreach ($items as $item)
                    @php
                        [$route, $label, $icon] = $item;
                        $section = $item[3] ?? null;
                        $active = request()->routeIs($route) && ($section === null || request()->route('section') === $section);
                    @endphp
                    <li>
                        <a href="{{ route($route, $section ? [$section] : []) }}" wire:navigate
                            @if ($active) aria-current="page" @endif
                            class="admin-sidebar-link">
                            <flux:icon :name="$icon" class="size-[18px] shrink-0" aria-hidden="true" />
                            <span>{{ $label }}</span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endforeach
</flux:sidebar.nav>
