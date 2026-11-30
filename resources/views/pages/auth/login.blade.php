<x-layouts::auth :title="__('Masuk')">
    <div class="space-y-7">
        <header class="space-y-2">
            <h1 class="text-4xl font-semibold tracking-tight text-zinc-950 dark:text-zinc-50">Masuk</h1>
            <p class="text-base leading-relaxed text-zinc-600 dark:text-zinc-300">Masuk dengan akun sekolahmu.</p>
        </header>

        <x-auth-session-status :status="session('status')" />

        <form method="POST" action="{{ route('login.store') }}" class="space-y-4">
            @csrf

            <flux:input
                name="email"
                label="Alamat email"
                :value="old('email')"
                type="email"
                required
                autocomplete="username"
                class="app-login-field"
                autocapitalize="none"
                spellcheck="false"
            />

            <flux:input
                name="password"
                label="Password"
                type="password"
                required
                autocomplete="current-password"
                class="app-login-field"
                viewable
            />

            <div class="flex min-h-11 flex-wrap items-center justify-between gap-x-4 gap-y-2">
                <flux:checkbox name="remember" label="Ingat saya" :checked="old('remember')" />

                @if (Route::has('password.request'))
                    <flux:link :href="route('password.request')" class="inline-flex min-h-11 items-center text-sm" wire:navigate>
                        Lupa password?
                    </flux:link>
                @endif
            </div>

            <flux:button variant="primary" type="submit" class="w-full !min-h-12 !rounded-xl !text-base" data-test="login-button">
                Masuk
            </flux:button>
        </form>
    </div>
</x-layouts::auth>
