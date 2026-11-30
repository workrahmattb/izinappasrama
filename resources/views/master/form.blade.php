<header class="admin-page-heading">
    <div class="min-w-0">
        <a href="{{ $indexUrl }}" wire:navigate class="mb-2 inline-flex min-h-10 items-center gap-1 text-sm font-medium text-accent-content">
            <flux:icon.chevron-left variant="mini" aria-hidden="true" /> {{ $sections[$section] }}
        </a>
        <h1>{{ $editing ? 'Edit '.$entity : $createLabel }}</h1>
        @if ($editing)
            <p class="wrap-anywhere">{{ $editing->name ?? $editing->uid }}</p>
        @endif
    </div>
</header>

@if ($errors->any())
    <div role="alert" class="admin-message text-red-700 dark:text-red-300">{{ $errors->first() }}</div>
@endif

<form method="POST" action="{{ route('master.save', [$section, $editing?->id, ...$base]) }}"
    enctype="multipart/form-data" class="admin-surface max-w-3xl"
    x-data="{ role: @js(old('role', $editing->role ?? 'member')) }">
    @csrf
    <div class="grid gap-x-6 gap-y-5 p-4 sm:grid-cols-2 sm:p-6">
        @foreach ($fields as $name => [$label])
            @php
                $type = $fields[$name][1] ?? 'text';
                $options = $name === 'role' && $editing?->role === 'super_admin' ? ['super_admin' => 'Super Admin'] : ($fields[$name][2] ?? []);
                $value = old($name, $editing?->{$name} ?? match ($name) {
                    'is_active' => 1, 'status' => 'active', 'role' => 'member', 'requires_note' => 0, default => null,
                });
                $required = match ($name) {
                    'name', 'member_code', 'dorm_id', 'uid', 'status', 'type', 'role', 'is_active', 'requires_note' => true,
                    'member_id' => $section === 'cards',
                    'email' => $section === 'users',
                    'password', 'password_confirmation' => ! $editing,
                    default => false,
                };
            @endphp
            <div @class(['min-w-0', 'sm:col-span-2' => in_array($name, ['notes', 'photo'], true)])
                @if ($name === 'member_id' && $section === 'users') x-show="role === 'member'" x-cloak @endif>
                @if ($type === 'select')
                    <flux:select :label="$label" :name="$name" :required="$required" x-on:change="if ($el.name === 'role') role = $el.value">
                        @if ($value === null && ! array_key_exists('', $options))
                            <option value="">Pilih {{ strtolower($label) }}</option>
                        @endif
                        @foreach ($options as $key => $option)
                            <option value="{{ $key }}" @selected($value !== null && (string) $value === (string) $key)>{{ $option }}</option>
                        @endforeach
                    </flux:select>
                @elseif ($type === 'rfid')
                    <flux:input :label="$label" :name="$name" :value="$value" :required="$required" maxlength="64" autocomplete="off" x-on:keydown.enter.prevent="$el.blur()" />
                    <p class="admin-field-help">Tempelkan kartu pada reader atau ketik UID secara manual.</p>
                @elseif ($type === 'file')
                    @if ($editing?->photo_path)
                        <img src="{{ route('members.photo', $editing->id) }}" alt="Foto siswa saat ini" class="mb-3 size-16 rounded-xl object-cover">
                    @endif
                    <flux:input :label="$label" :name="$name" type="file" accept="image/jpeg,image/png,image/webp" />
                    <p class="admin-field-help">JPG, PNG, atau WebP. Maksimal 2 MB.</p>
                @elseif ($type === 'password')
                    <flux:input :label="$label" :name="$name" type="password" :required="$required" minlength="12" autocomplete="new-password" viewable />
                    @if ($name === 'password')
                        <p class="admin-field-help">{{ $editing ? 'Kosongkan untuk mempertahankan password saat ini.' : 'Gunakan minimal 12 karakter.' }}</p>
                    @endif
                @elseif ($name === 'notes')
                    <flux:textarea :label="$label" :name="$name" rows="3" maxlength="255">{{ $value }}</flux:textarea>
                @else
                    <flux:input :label="$label" :name="$name" :type="$type" :value="$value" :required="$required" maxlength="255" />
                @endif
            </div>
        @endforeach
    </div>

    <div class="flex flex-wrap justify-end gap-2 border-t border-zinc-200 p-4 dark:border-zinc-800">
        <flux:button :href="$indexUrl" wire:navigate>Batal</flux:button>
        <flux:button type="submit" variant="primary">{{ $editing ? 'Simpan perubahan' : $createLabel }}</flux:button>
    </div>
</form>

@if ($section === 'members' && $editing)
    <section class="flex max-w-3xl flex-wrap items-center justify-between gap-3 rounded-xl border border-zinc-200 p-4 dark:border-zinc-800">
        <div>
            <h2 class="font-semibold">Arsipkan siswa</h2>
            <p class="admin-field-help">Siswa dihapus dari daftar aktif. Riwayat izin tetap tersimpan.</p>
        </div>
        <flux:modal.trigger name="archive-student">
            <flux:button variant="danger">Arsipkan</flux:button>
        </flux:modal.trigger>
        <flux:modal name="archive-student" class="w-full max-w-md">
            <form method="POST" action="{{ route('master.remove-student', [$editing->id, ...$base]) }}" class="space-y-4">
                @csrf
                @method('DELETE')
                <flux:heading size="lg">Arsipkan {{ $editing->name }}?</flux:heading>
                <flux:text>Selesaikan izin yang masih aktif sebelum mengarsipkan siswa.</flux:text>
                <div class="flex justify-end gap-2">
                    <flux:modal.close><flux:button type="button">Batal</flux:button></flux:modal.close>
                    <flux:button type="submit" variant="danger">Arsipkan siswa</flux:button>
                </div>
            </form>
        </flux:modal>
    </section>
@endif
