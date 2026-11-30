<x-layouts::app title="Beranda">
    <div class="admin-workspace">
        <header class="admin-page-heading">
            <div>
                <h1>Ringkasan perizinan</h1>
                <p>Pantau izin siswa dan aktivitas pos hari ini.</p>
            </div>
            <flux:button :href="route('permits.create')" variant="primary" icon="plus" wire:navigate>Buat izin</flux:button>
        </header>

        <section class="admin-surface p-5 sm:p-6" aria-labelledby="permits-today">
            <div class="flex items-center gap-3">
                <span class="admin-tint grid size-11 place-items-center rounded-xl">
                    <flux:icon.calendar-days class="size-5" aria-hidden="true" />
                </span>
                <h2 id="permits-today" class="text-lg font-semibold tracking-tight">Izin diterbitkan hari ini</h2>
            </div>
            <div class="mt-5 flex flex-wrap items-end justify-between gap-3">
                <p class="text-5xl font-semibold tracking-tight tabular-nums">{{ number_format($issuedToday, 0, ',', '.') }}</p>
                <flux:button :href="route('permits.history')" variant="ghost" icon-trailing="arrow-right" wire:navigate>Lihat daftar izin</flux:button>
            </div>
        </section>

        <section class="space-y-3" aria-labelledby="admin-status-title">
            <h2 id="admin-status-title" class="text-lg font-semibold tracking-tight">Status saat ini</h2>
            <div class="grid gap-3 sm:grid-cols-3">
                @foreach ([
                    ['Siswa aktif', $students, route('master.index', 'members'), 'Data siswa yang aktif'],
                    ['Izin siap keluar', $ready, route('permits.ready'), 'Menunggu konfirmasi gerbang'],
                    ['Siswa di luar', $outside, route('permits.outside'), 'Belum tercatat kembali'],
                ] as [$label, $value, $url, $description])
                    <a href="{{ $url }}" wire:navigate class="admin-surface group block p-5 hover:border-accent focus-visible:outline-2 focus-visible:outline-accent">
                        <span class="block text-sm font-medium text-zinc-600 dark:text-zinc-300">{{ $label }}</span>
                        <span class="mt-2 block text-3xl font-semibold tracking-tight tabular-nums">{{ number_format($value, 0, ',', '.') }}</span>
                        <span class="mt-1 block text-xs text-zinc-600 dark:text-zinc-400">{{ $description }}</span>
                    </a>
                @endforeach
            </div>
        </section>

        <section class="space-y-3" aria-labelledby="admin-data-title">
            <h2 class="text-lg font-semibold" id="admin-data-title">Kelola data</h2>
            <div class="admin-surface divide-y divide-zinc-200 dark:divide-zinc-800">
                @foreach ([
                    ['members', 'Kelola Siswa', 'Identitas, asrama, dan status siswa', 'academic-cap'],
                    ['dorms', 'Kelola Asrama', 'Nama dan catatan asrama', 'building-office'],
                    ['cards', 'Kartu RFID', 'UID, pemilik, dan status kartu', 'credit-card'],
                    ['stations', 'Stasiun', 'Lokasi dan tipe pos pemindaian', 'map-pin'],
                    ['leave_types', 'Jenis izin', 'Pilihan izin dan kebutuhan catatan', 'tag'],
                    ['users', 'Pengguna', 'Akun dan peran akses', 'users'],
                    ['audit_logs', 'Audit log', 'Riwayat perubahan data', 'clock'],
                ] as [$section, $label, $detail, $icon])
                    <a href="{{ route('master.index', $section) }}" wire:navigate class="group flex items-center gap-3 px-4 py-3 hover:bg-zinc-50 focus-visible:outline-2 focus-visible:-outline-offset-2 focus-visible:outline-accent dark:hover:bg-zinc-800">
                        <span class="grid size-9 shrink-0 place-items-center rounded-lg bg-zinc-100 text-zinc-700 dark:bg-zinc-800 dark:text-zinc-300">
                            <flux:icon :name="$icon" class="size-5" aria-hidden="true" />
                        </span>
                        <span class="min-w-0 flex-1">
                            <span class="block text-sm font-semibold">{{ $label }}</span>
                            <span class="block text-xs text-zinc-600 dark:text-zinc-400">{{ $detail }}</span>
                        </span>
                        <flux:icon.chevron-right variant="mini" class="text-zinc-500" aria-hidden="true" />
                    </a>
                @endforeach
            </div>
        </section>
    </div>
</x-layouts::app>
