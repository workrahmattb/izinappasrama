<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        @include('partials.head')
    </head>
    <body @class(['min-h-screen bg-zinc-100 dark:bg-zinc-950', 'admin-shell' => auth()->user()->can('manage-master')])>
        <flux:sidebar sticky collapsible="mobile" class="border-e border-zinc-200 bg-zinc-50 dark:border-zinc-700 dark:bg-zinc-900">
            <flux:sidebar.header>
                @can('manage-master')
                    <a href="{{ route('dashboard') }}" wire:navigate class="flex min-w-0 items-center gap-3 px-1 py-2">
                        <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-accent text-accent-foreground">
                            <flux:icon.clipboard-document-list class="size-5" aria-hidden="true" />
                        </span>
                        <span class="min-w-0">
                            <span class="block text-lg leading-tight font-semibold tracking-tight">{{ config('app.name') }}</span>
                            <span class="block text-xs text-zinc-600 dark:text-zinc-400">{{ auth()->user()->role === 'super_admin' ? 'Super Admin' : 'Admin' }}</span>
                        </span>
                    </a>
                @else
                    <x-app-logo :sidebar="true" href="{{ route('dashboard') }}" wire:navigate />
                @endcan
                <flux:sidebar.collapse class="lg:hidden" />
            </flux:sidebar.header>

            @can('manage-master')
                @include('layouts.app.admin-navigation')
            @else
                <flux:sidebar.nav>
                    <flux:sidebar.item icon="home" :href="route('dashboard')" :current="request()->routeIs('dashboard')" wire:navigate>Beranda</flux:sidebar.item>
                    @if (auth()->user()->role === 'member')
                        <flux:sidebar.item :href="route('permits.mine')" :current="request()->routeIs('permits.mine')" wire:navigate>Izin Saya</flux:sidebar.item>
                    @endif
                </flux:sidebar.nav>
            @endcan

            <flux:spacer />

            <x-desktop-user-menu class="hidden lg:block" :name="auth()->user()->name" />
        </flux:sidebar>

        <!-- Mobile User Menu -->
        <flux:header class="lg:hidden">
            <flux:sidebar.toggle class="lg:hidden" icon="bars-2" inset="left" />
            @can('manage-master')
                <span class="text-base font-semibold tracking-tight">{{ config('app.name') }}</span>
            @endcan

            <flux:spacer />

            <flux:dropdown position="top" align="end">
                <flux:profile
                    :initials="auth()->user()->initials()"
                    icon-trailing="chevron-down"
                />

                <flux:menu>
                    <flux:menu.radio.group>
                        <div class="p-0 text-sm font-normal">
                            <div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
                                <flux:avatar
                                    :name="auth()->user()->name"
                                    :initials="auth()->user()->initials()"
                                />

                                <div class="grid flex-1 text-start text-sm leading-tight">
                                    <flux:heading class="truncate">{{ auth()->user()->name }}</flux:heading>
                                    <flux:text class="truncate">{{ auth()->user()->email }}</flux:text>
                                </div>
                            </div>
                        </div>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <flux:menu.radio.group>
                        <flux:menu.item :href="route('profile.edit')" icon="cog" wire:navigate>
                            {{ __('Settings') }}
                        </flux:menu.item>
                    </flux:menu.radio.group>

                    <flux:menu.separator />

                    <form method="POST" action="{{ route('logout') }}" class="w-full">
                        @csrf
                        <flux:menu.item
                            as="button"
                            type="submit"
                            icon="arrow-right-start-on-rectangle"
                            class="w-full cursor-pointer"
                            data-test="logout-button"
                        >
                            {{ __('Log out') }}
                        </flux:menu.item>
                    </form>
                </flux:menu>
            </flux:dropdown>
        </flux:header>

        {{ $slot }}

        @persist('toast')
            <flux:toast.group>
                <flux:toast />
            </flux:toast.group>
        @endpersist

        @fluxScripts
    </body>
</html>
