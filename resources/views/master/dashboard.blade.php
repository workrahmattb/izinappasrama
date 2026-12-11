<x-layouts::app title="Ringkasan">
    <div class="admin-workspace">
        <header class="admin-page-heading">
            <h1>Ringkasan perizinan</h1>
            <flux:button :href="route('permits.create')" variant="primary" icon="plus" wire:navigate>Buat izin</flux:button>
        </header>

        <section class="admin-surface divide-y divide-zinc-200 dark:divide-zinc-800" aria-labelledby="gate-status">
            <div class="px-4 py-3 sm:px-5">
                <h2 id="gate-status" class="text-base font-semibold">Status gerbang</h2>
            </div>
            @foreach ([
                ['Siap keluar', $ready, route('permits.ready'), 'Menunggu konfirmasi gerbang'],
                ['Siswa di luar', $outside, route('permits.outside'), 'Belum tercatat kembali'],
            ] as [$label, $value, $url, $description])
                <a href="{{ $url }}" wire:navigate class="admin-summary-row">
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold">{{ $label }}</span>
                        <span class="block text-sm text-zinc-600 dark:text-zinc-400">{{ $description }}</span>
                    </span>
                    <span class="text-2xl font-semibold text-accent-content tabular-nums">{{ number_format($value, 0, ',', '.') }}</span>
                    <flux:icon.chevron-right class="size-4 shrink-0 text-zinc-500" aria-hidden="true" />
                </a>
            @endforeach
        </section>

        <section class="admin-surface divide-y divide-zinc-200 dark:divide-zinc-800" aria-label="Izin dan data siswa">
            @foreach ([
                ['Izin diterbitkan hari ini', $issuedToday, route('permits.history')],
                ['Siswa aktif', $students, route('master.index', 'members')],
            ] as [$label, $value, $url])
                <a href="{{ $url }}" wire:navigate class="admin-summary-row">
                    <span class="min-w-0 flex-1 text-sm font-medium">{{ $label }}</span>
                    <span class="text-base font-semibold tabular-nums">{{ number_format($value, 0, ',', '.') }}</span>
                    <flux:icon.chevron-right class="size-4 shrink-0 text-zinc-500" aria-hidden="true" />
                </a>
            @endforeach
        </section>
    </div>
</x-layouts::app>
