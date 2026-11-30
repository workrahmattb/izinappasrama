<x-layouts::app title="Beranda">
    <div class="izin-page">
        <header>
            <p class="izin-kicker">Sistem Perizinan Siswa</p>
            <h1>Beranda</h1>
        </header>
        <section class="izin-panel space-y-4">
            <h2 class="text-xl font-semibold">{{ auth()->user()->name }}</h2>
            <div class="izin-actions">
                @can('permission')
                    <flux:button :href="route('permits.create')" variant="primary" wire:navigate>Buat Izin Keluar</flux:button>
                    <flux:button :href="route('permits.history')" wire:navigate>Daftar Izin</flux:button>
                @endcan
                @can('gate')
                    <flux:button :href="route('permits.gate')" wire:navigate>Scan Gerbang</flux:button>
                    <flux:button :href="route('permits.outside')" wire:navigate>Sedang di Luar</flux:button>
                @endcan
                @can('manage-master')
                    <flux:button :href="route('master.index', 'members')" wire:navigate>Kelola Siswa</flux:button>
                    <flux:button :href="route('master.index', 'dorms')" wire:navigate>Kelola Asrama</flux:button>
                @endcan
                @if (auth()->user()->role === 'member')
                    <flux:button :href="route('permits.mine')" variant="primary" wire:navigate>Izin Saya</flux:button>
                @endif
            </div>
        </section>
    </div>
</x-layouts::app>
