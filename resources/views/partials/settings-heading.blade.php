@if (in_array(auth()->user()?->role, ['permission_admin', 'guard'], true))
    <div class="izin-page mb-5">
        <h1>Akun</h1>
    </div>
@else
    <div class="relative mb-6 w-full">
        <flux:heading size="xl" level="1">{{ __('Settings') }}</flux:heading>
        <flux:subheading size="lg" class="mb-6">{{ __('Manage your profile and account settings') }}</flux:subheading>
        <flux:separator variant="subtle" />
    </div>
@endif
