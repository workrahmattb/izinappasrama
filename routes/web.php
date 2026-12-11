<?php

use App\Http\Controllers\MasterDataController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::get('/', fn () => to_route(auth()->check() ? 'dashboard' : 'login'))->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('dashboard', fn () => match (auth()->user()?->role) {
        'permission_admin' => to_route('permits.create'),
        'guard' => to_route('permits.gate'),
        'super_admin', 'admin' => view('master.dashboard', [
            'issuedToday' => DB::table('leave_permits')
                ->where('issued_at', '>=', now(config('permissions.timezone'))->startOfDay()->utc())
                ->where('issued_at', '<', now(config('permissions.timezone'))->startOfDay()->addDay()->utc())->count(),
            'students' => DB::table('members')->whereNull('deleted_at')->where('is_active', true)->count(),
            'ready' => DB::table('leave_permits')->where('status', 'ready')->where('valid_until', '>', now())->count(),
            'outside' => DB::table('leave_permits')->whereIn('status', ['out', 'overdue'])->count(),
        ]),
        default => view('dashboard'),
    })->name('dashboard');
});

require __DIR__.'/settings.php';

Route::middleware(['auth', 'verified'])->group(function () {
    Route::livewire('perizinan/buat', 'pages::permits.scan')->middleware('can:permission')->name('permits.create');
    Route::livewire('perizinan/daftar', 'pages::permits.board')->middleware('can:permission')->name('permits.history');
    Route::livewire('gerbang/scan', 'pages::permits.scan')->defaults('desk', 'gate')->middleware('can:gate')->name('permits.gate');
    Route::livewire('gerbang/izin-keluar', 'pages::permits.board')->middleware('can:gate')->name('permits.ready');
    Route::livewire('gerbang/sedang-di-luar', 'pages::permits.board')->middleware('can:gate')->name('permits.outside');
    Route::livewire('izin-saya', 'pages::permits.board')->name('permits.mine');
});

Route::middleware(['auth', 'verified', 'can:manage-master'])->prefix('admin')->group(function () {
    Route::get('data/{section}', [MasterDataController::class, 'index'])->name('master.index');
    Route::post('data/{section}/{id?}', [MasterDataController::class, 'save'])->whereNumber('id')->name('master.save');
    Route::delete('data/{section}/{id}', [MasterDataController::class, 'remove'])->whereNumber('id')->name('master.remove');
    Route::delete('siswa/{member}', [MasterDataController::class, 'removeStudent'])->whereNumber('member')->name('master.remove-student');
});

Route::get('foto-siswa/{member}', [MasterDataController::class, 'photo'])
    ->middleware(['auth', 'verified'])->whereNumber('member')->name('members.photo');
