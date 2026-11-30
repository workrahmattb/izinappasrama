@if (in_array(auth()->user()?->role, ['permission_admin', 'guard'], true))
    <div class="space-y-4">
        <nav aria-label="Pengaturan akun" class="grid grid-cols-3 gap-1 rounded-2xl bg-zinc-200/70 p-1 dark:bg-zinc-800">
            @foreach (['profile.edit' => 'Profil', 'security.edit' => 'Keamanan', 'appearance.edit' => 'Tampilan'] as $route => $label)
                <a href="{{ route($route) }}" wire:navigate @if (request()->routeIs($route)) aria-current="page" @endif
                    @class([
                        'grid min-h-11 place-items-center rounded-xl px-1 text-center text-sm font-medium focus-visible:outline-2 focus-visible:outline-accent',
                        'bg-white shadow-sm dark:bg-zinc-700' => request()->routeIs($route),
                        'text-zinc-600 dark:text-zinc-300' => ! request()->routeIs($route),
                    ])>{{ $label }}</a>
            @endforeach
        </nav>

        <section class="izin-panel space-y-5">
            @if ($heading)
                <flux:heading size="lg">{{ $heading }}</flux:heading>
            @endif
            @if ($subheading)
                <flux:subheading>{{ $subheading }}</flux:subheading>
            @endif
            {{ $slot }}
        </section>

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <flux:button type="submit" icon="arrow-right-start-on-rectangle" class="w-full !min-h-11">Keluar dari akun</flux:button>
        </form>
    </div>
@else
    <div class="flex items-start max-md:flex-col">
        <div class="me-10 w-full pb-4 md:w-[220px]">
            <flux:navlist aria-label="{{ __('Settings') }}">
                <flux:navlist.item :href="route('profile.edit')" wire:navigate>{{ __('Profile') }}</flux:navlist.item>
                <flux:navlist.item :href="route('security.edit')" wire:navigate>{{ __('Security') }}</flux:navlist.item>
                <flux:navlist.item :href="route('appearance.edit')" wire:navigate>{{ __('Appearance') }}</flux:navlist.item>
            </flux:navlist>
        </div>

        <flux:separator class="md:hidden" />

        <div class="flex-1 self-stretch max-md:pt-6">
            <flux:heading>{{ $heading ?? '' }}</flux:heading>
            <flux:subheading>{{ $subheading ?? '' }}</flux:subheading>

            <div class="mt-5 w-full max-w-lg">
                {{ $slot }}
            </div>
        </div>
    </div>
@endif
