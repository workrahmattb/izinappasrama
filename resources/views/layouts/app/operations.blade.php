@php
    $isGuard = auth()->user()->role === 'guard';
    $tabs = $isGuard
        ? [
            ['permits.gate', 'Scan', 'qr-code'],
            ['permits.ready', 'Siap keluar', 'clipboard-document-list'],
            ['permits.outside', 'Di Luar', 'arrow-right-start-on-rectangle'],
        ]
        : [
            ['permits.create', 'Buat Izin', 'document-plus'],
            ['permits.history', 'Daftar Izin', 'rectangle-stack'],
        ];
    $tabs[] = ['profile.edit', 'Akun', 'user-circle'];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
        <meta name="theme-color" media="(prefers-color-scheme: light)" content="#f5f5f5">
        <meta name="theme-color" media="(prefers-color-scheme: dark)" content="#0a0a0a">
    </head>
    <body class="operations-theme font-sans bg-zinc-100 text-zinc-950 antialiased dark:bg-zinc-950 dark:text-zinc-50">
        <div class="operations-shell mx-auto min-h-svh w-full max-w-xl px-4 sm:px-6">
            <header class="grid min-h-16 grid-cols-[1fr_auto] items-center gap-x-3 gap-y-2 py-3">
                <div class="flex items-center gap-2.5 font-semibold tracking-tight">
                    <span class="grid size-8 place-items-center rounded-xl bg-accent text-accent-foreground">
                        <flux:icon.identification variant="solid" class="size-4" aria-hidden="true" />
                    </span>
                    {{ config('app.name') }}
                </div>
                <span class="text-end text-sm font-medium text-zinc-600 dark:text-zinc-300">{{ $isGuard ? 'Satpam' : 'Admin Perizinan' }}</span>
                <x-workspace-date class="col-span-2 flex text-sm text-zinc-600 dark:text-zinc-300" />
            </header>

            <main id="operations-content" class="min-w-0 pt-3">
                {{ $slot }}
            </main>
        </div>

        <nav aria-label="Navigasi utama" class="operations-tab-bar">
            @foreach ($tabs as [$route, $label, $icon])
                @php
                    $current = $route === 'profile.edit'
                        ? request()->routeIs('profile.edit', 'security.edit', 'appearance.edit', 'password.confirm')
                        : request()->routeIs($route);
                @endphp
                <a href="{{ route($route) }}" wire:navigate @if ($current) aria-current="page" @endif
                    class="operations-tab">
                    <span class="operations-tab-icon">
                        <flux:icon :name="$icon" :variant="$current ? 'solid' : 'outline'" class="size-[21px]" aria-hidden="true" />
                    </span>
                    <span>{{ $label }}</span>
                </a>
            @endforeach
        </nav>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
