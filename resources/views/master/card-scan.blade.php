@php
    $studentOptions = $fields['member_id'][2] ?? [];
    unset($studentOptions['']);
    $initialUid = old('uid');
@endphp

<section class="admin-surface max-w-3xl" aria-labelledby="card-scan-heading" x-data="cardScanner(@js($initialUid))">
    <div class="flex flex-col gap-1 border-b border-zinc-200 px-4 py-3 sm:px-5 dark:border-zinc-800">
        <h2 id="card-scan-heading" class="text-base font-semibold">Scan kartu</h2>
        <p class="admin-field-help">Tempelkan kartu RFID, lalu pilih siswa pemilik kartu.</p>
    </div>

    @if ($errors->any())
        <div role="alert" class="admin-message text-red-700 dark:text-red-300">{{ $errors->first() }}</div>
    @endif

    <form method="POST" action="{{ route('master.save', [$section, ...$base]) }}">
        @csrf
        <input type="hidden" name="status" value="active">

        <div x-show="! scanned" x-cloak x-on:click="focusReader()"
            class="m-4 grid cursor-pointer justify-items-center gap-3 rounded-xl bg-zinc-50 px-4 py-8 text-center sm:m-5 dark:bg-zinc-800/60">
            <input x-ref="uid" x-model="uid" type="text" tabindex="-1" inputmode="none" maxlength="64"
                autocomplete="off" name="uid" aria-label="Pembaca kartu RFID"
                x-on:keydown.enter.prevent="capture()" class="sr-only">
            <div class="relative grid size-16 place-items-center rounded-2xl bg-emerald-100 text-emerald-900 dark:bg-emerald-950 dark:text-emerald-200" aria-hidden="true">
                <flux:icon.credit-card class="size-8" />
                <flux:icon.signal class="absolute -top-2 -right-2 size-6 rounded-full bg-zinc-50 p-1 dark:bg-zinc-800" />
            </div>
            <div class="space-y-1">
                <p class="text-xl font-semibold tracking-tight">Tempelkan kartu</p>
                <p class="admin-field-help">Dekatkan kartu RFID ke reader.</p>
            </div>
            <p x-show="invalid" x-cloak role="alert" class="text-sm font-medium text-red-700 dark:text-red-300">
                UID kartu tidak valid. Tap ulang kartu.
            </p>
        </div>

        <div x-show="scanned" x-cloak class="grid gap-4 p-4 sm:p-5">
            <div class="flex flex-wrap items-center justify-between gap-3 rounded-xl bg-zinc-50 px-4 py-3 dark:bg-zinc-800/60">
                <div class="min-w-0">
                    <p class="text-xs font-medium text-zinc-600 dark:text-zinc-400">UID kartu</p>
                    <p class="font-mono font-semibold tracking-tight wrap-anywhere" x-text="uid"></p>
                </div>
                <flux:button type="button" x-on:click="rescan()" icon="arrow-path">Scan ulang</flux:button>
            </div>
            <flux:select label="Nama siswa" name="member_id" x-ref="student" required>
                <option value="">Pilih siswa</option>
                @foreach ($studentOptions as $id => $name)
                    <option value="{{ $id }}" @selected((string) old('member_id') === (string) $id)>{{ $name }}</option>
                @endforeach
            </flux:select>
            <p class="admin-field-help">Kartu akan aktif dan terhubung ke siswa yang dipilih.</p>
        </div>

        <div class="flex flex-wrap justify-end gap-2 border-t border-zinc-200 p-4 sm:px-5 dark:border-zinc-800">
            <flux:button :href="$indexUrl" variant="ghost" wire:navigate>Batal</flux:button>
            <flux:button type="submit" variant="primary" x-show="scanned" x-cloak>Simpan kartu</flux:button>
        </div>
    </form>
</section>
