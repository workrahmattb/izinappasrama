<!DOCTYPE html>
<html lang="id">
<head>
    @php($title = 'Perizinan Siswa')
    @include('partials.head')
</head>
<body class="bg-zinc-100 text-zinc-950 antialiased dark:bg-zinc-950 dark:text-zinc-50">
    <main class="grid min-h-svh place-items-center p-5 sm:p-8">
        <div class="izin-page max-w-xl">
            <section class="izin-panel space-y-5 sm:p-10">
                <div class="grid size-12 place-items-center rounded-xl bg-accent text-accent-foreground">
                    <flux:icon.identification aria-hidden="true" />
                </div>
                <div>
                    <p class="izin-kicker">AppIzin</p>
                    <h1>Perizinan Keluar Siswa</h1>
                </div>
                <p class="text-zinc-700 dark:text-zinc-300">Buat izin di meja perizinan dan konfirmasi keluar atau kembali di Pos Satpam dengan kartu RFID.</p>
                <div class="izin-actions">
                    @auth
                        <flux:button :href="route('dashboard')" variant="primary">Buka beranda</flux:button>
                    @else
                        <flux:button :href="route('login')" variant="primary">Masuk</flux:button>
                    @endauth
                </div>
            </section>
        </div>
    </main>
</body>
</html>
