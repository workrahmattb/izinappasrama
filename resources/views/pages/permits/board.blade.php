<?php

use App\Services\PermitDesk;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpKernel\Exception\HttpException;

new class extends Component {
    use WithPagination;

    #[Locked]
    public string $mode;
    public string $search = '';
    public string $status = '';
    public string $date = '';
    public int $dorm = 0;
    public int $type = 0;
    public string $reason = '';
    #[Locked]
    public ?int $selected = null;
    #[Locked]
    public bool $cancel = false;
    public string $notice = '';

    public function mount(): void
    {
        $this->mode = match (request()->route()->getName()) {
            'permits.ready' => 'ready',
            'permits.outside' => 'outside',
            'permits.mine' => 'mine',
            default => 'history',
        };
        $this->authorizeBoard();
    }

    public function updating(string $property): void
    {
        if (in_array($property, ['search', 'status', 'date', 'dorm', 'type'], true)) {
            $this->resetPage();
        }
    }

    public function selectPermit(int $id, bool $cancel): void
    {
        abort_unless($this->mode === 'history', 403);
        Gate::authorize('permission');
        $this->selected = $id;
        $this->cancel = $cancel;
        $this->reason = '';
        $this->resetValidation();
    }

    public function closePermit(PermitDesk $desk): void
    {
        abort_unless($this->mode === 'history' && $this->selected, 403);
        try {
            $desk->close($this->selected, $this->reason, $this->cancel);
            $this->notice = 'Perubahan izin tersimpan.';
        } catch (HttpException $exception) {
            if ($exception->getStatusCode() !== 409) {
                throw $exception;
            }
            $this->notice = $exception->getMessage();
        }

        $this->reset('selected', 'reason');
    }

    private function authorizeBoard(): void
    {
        match ($this->mode) {
            'history' => Gate::authorize('permission'),
            'mine' => abort_unless(auth()->user()?->role === 'member', 403),
            default => Gate::authorize('gate'),
        };
    }

    public function rendering($view): void
    {
        $this->authorizeBoard();
        $query = DB::table('leave_permits as p')->join('members as m', 'm.id', '=', 'p.member_id')
            ->join('dorms as d', 'd.id', '=', 'm.dorm_id')->join('leave_types as t', 't.id', '=', 'p.leave_type_id')
            ->select('p.*', 'm.name', 'm.member_code', 'd.name as dorm_name', 't.name as type_name');
        $zone = config('permissions.timezone');
        $today = now($zone)->toDateString();

        match ($this->mode) {
            'ready' => $query->where('p.status', 'ready')->where('p.valid_until', '>', now()),
            'outside' => $query->whereIn('p.status', ['out', 'overdue'])->orderBy('p.return_due_date'),
            'mine' => $query->where('p.member_id', auth()->user()->member_id),
            default => $query
                ->when($this->status !== '', fn (Builder $q) => $q->where('p.status', $this->status))
                ->when($this->dorm > 0, fn (Builder $q) => $q->where('m.dorm_id', $this->dorm))
                ->when($this->type > 0, fn (Builder $q) => $q->where('p.leave_type_id', $this->type)),
        };

        if ($this->mode === 'history' && preg_match('/^\d{4}-\d{2}-\d{2}$/D', $this->date)) {
            [$year, $month, $day] = array_map('intval', explode('-', $this->date));
            if (checkdate($month, $day, $year)) {
                $start = \Carbon\CarbonImmutable::parse($this->date, $zone)->startOfDay();
                $query->where('p.issued_at', '>=', $start->utc())->where('p.issued_at', '<', $start->addDay()->utc());
            }
        }

        if ($this->mode !== 'mine' && trim($this->search) !== '') {
            $term = '%'.trim($this->search).'%';
            $query->where(fn (Builder $q) => $q->whereLike('m.name', $term)->orWhereLike('m.member_code', $term));
        }

        $view->with([
            'permits' => $query->orderByDesc('p.id')->paginate(15),
            'today' => $today,
            'dorms' => $this->mode === 'history' ? DB::table('dorms')->orderBy('name')->get() : [],
            'types' => $this->mode === 'history' ? DB::table('leave_types')->orderBy('name')->get() : [],
        ]);
    }
};
?>

<div class="izin-page" @if (in_array($mode, ['ready', 'outside'])) wire:poll.visible.3s @endif>
    <header>
        <h1>{{ match ($mode) { 'ready' => 'Izin Keluar', 'outside' => 'Sedang di Luar', 'mine' => 'Izin Saya', default => 'Daftar Izin' } }}</h1>
    </header>
    @if ($mode !== 'mine')
        <div class="izin-panel space-y-4">
            <flux:input label="Cari siswa" wire:model.live.debounce.300ms="search" placeholder="Nama atau NIS" />
            @if ($mode === 'history')
                <details class="border-t border-zinc-200 pt-3 dark:border-zinc-700">
                    <summary class="flex min-h-11 cursor-pointer items-center gap-2 font-medium">
                        <flux:icon.funnel variant="mini" aria-hidden="true" />
                        Filter izin
                        @if ($status !== '' || $dorm || $type || $date)
                            <flux:badge color="blue" size="sm">Aktif</flux:badge>
                        @endif
                    </summary>
                    <div class="grid gap-4 sm:grid-cols-2">
                        <flux:select label="Status" wire:model.live="status">
                            <option value="">Semua</option>
                            @foreach (PermitDesk::LABELS as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </flux:select>
                        <flux:select label="Asrama" wire:model.live="dorm">
                            <option value="0">Semua</option>
                            @foreach ($dorms as $item) <option value="{{ $item->id }}">{{ $item->name }}</option> @endforeach
                        </flux:select>
                        <flux:select label="Jenis izin" wire:model.live="type">
                            <option value="0">Semua</option>
                            @foreach ($types as $item) <option value="{{ $item->id }}">{{ $item->name }}</option> @endforeach
                        </flux:select>
                        <flux:input label="Tanggal izin" wire:model.live="date" type="date" />
                    </div>
                </details>
            @endif
        </div>
    @endif
    @if ($notice) <p role="status">{{ $notice }}</p> @endif

    <div class="grid gap-3">
        @forelse ($permits as $permit)
            @php
                $state = match (true) {
                    $permit->status === 'out' && $permit->return_due_date < $today => 'overdue',
                    $permit->status === 'ready' && $permit->valid_until <= now()->toDateTimeString() => 'expired',
                    default => $permit->status,
                };
            @endphp
            <article class="izin-panel space-y-3" wire:key="permit-{{ $permit->id }}">
                <div class="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h2 class="break-words text-lg font-semibold">{{ $permit->name }}</h2>
                        <p class="izin-muted">{{ $permit->dorm_name }} · {{ $permit->type_name }}</p>
                    </div>
                    <flux:badge :color="match ($state) { 'overdue' => 'red', 'out' => 'amber', 'ready' => 'blue', 'returned' => 'green', default => 'zinc' }">{{ PermitDesk::LABELS[$state] }}</flux:badge>
                </div>
                <p class="text-sm font-medium">Kembali sebelum akhir {{ \Carbon\CarbonImmutable::parse($permit->return_due_date)->locale('id')->translatedFormat('j F Y') }}</p>
                @if ($permit->returned_at && \Carbon\CarbonImmutable::parse($permit->returned_at, 'UTC')->setTimezone(config('permissions.timezone'))->toDateString() > $permit->return_due_date)
                    <p class="izin-error">Kembali terlambat</p>
                @endif
                @if ($mode === 'history' && in_array($state, ['ready', 'out', 'overdue']))
                    @if ($selected === $permit->id)
                        <form wire:submit="closePermit" class="space-y-3">
                            <flux:input label="Alasan" wire:model="reason" maxlength="255" required />
                            <flux:button type="submit" variant="danger">{{ $state === 'ready' ? 'Konfirmasi pembatalan' : 'Konfirmasi penutupan' }}</flux:button>
                        </form>
                    @else
                        <flux:button wire:click="selectPermit({{ $permit->id }}, @js($state === 'ready'))">{{ $state === 'ready' ? 'Batalkan izin' : 'Tutup manual' }}</flux:button>
                    @endif
                @endif
            </article>
        @empty
            <div class="izin-panel grid justify-items-center gap-2 py-8 text-center">
                <span class="grid size-12 place-items-center rounded-2xl bg-zinc-100 text-zinc-600 dark:bg-zinc-800 dark:text-zinc-300">
                    <flux:icon.clipboard-document-list class="size-5" aria-hidden="true" />
                </span>
                <p class="font-semibold">{{ match ($mode) {
                    'ready' => 'Tidak ada izin siap keluar',
                    'outside' => 'Tidak ada siswa di luar',
                    'mine' => 'Belum ada izin',
                    default => 'Tidak ada izin yang cocok',
                } }}</p>
            </div>
        @endforelse
    </div>
    {{ $permits->links() }}
</div>
