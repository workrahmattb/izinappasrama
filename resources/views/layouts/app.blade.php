@if (in_array(auth()->user()?->role, ['permission_admin', 'guard'], true))
    <x-layouts::app.operations :title="$title ?? null">
        {{ $slot }}
    </x-layouts::app.operations>
@else
    <x-layouts::app.sidebar :title="$title ?? null">
        <flux:main class="min-w-0">
            @can('manage-master')
                <div class="admin-topbar flex items-center justify-between gap-3 border-zinc-200 text-sm text-zinc-600 dark:border-zinc-800 dark:text-zinc-300">
                    <span>Ruang perizinan siswa</span>
                    <x-workspace-date class="hidden sm:flex" />
                </div>
            @endcan
            {{ $slot }}
        </flux:main>
    </x-layouts::app.sidebar>
@endif
