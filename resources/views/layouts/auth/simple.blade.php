<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body class="min-h-screen bg-zinc-50 antialiased dark:bg-zinc-950">
        <main class="grid min-h-svh items-center px-5 py-10 sm:px-8">
            <div class="izin-auth mx-auto w-full max-w-[24rem]">
                <div class="mb-7 inline-flex items-center gap-3 text-base font-semibold text-zinc-800 dark:text-zinc-100">
                    <span class="grid size-11 place-items-center rounded-2xl bg-blue-100 text-blue-800 dark:bg-blue-950 dark:text-blue-200">
                        <flux:icon.identification variant="solid" class="size-5" aria-hidden="true" />
                    </span>
                    {{ config('app.name', 'AppIzin') }}
                </div>
                {{ $slot }}
            </div>
        </main>

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
