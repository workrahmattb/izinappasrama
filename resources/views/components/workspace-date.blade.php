@php($date = now(config('permissions.timezone'))->locale('id'))

<span {{ $attributes->class('items-center gap-2') }}>
    <flux:icon.calendar-days class="size-4 shrink-0" aria-hidden="true" />
    <time datetime="{{ $date->toDateString() }}">{{ $date->translatedFormat('l, j F Y') }}</time>
</span>
