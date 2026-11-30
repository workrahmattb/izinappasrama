<?php

use App\Models\User;
use App\Services\Audit;
use App\Services\PermitDesk;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schedule;
use Illuminate\Support\Facades\Validator;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::call(
    fn () => app(PermitDesk::class)->refreshStatuses(),
)->name('permit-statuses')->everyMinute()->withoutOverlapping();

Artisan::command('permissions:admin {email} {--super : Siapkan akun Super Admin}', function (string $email) {
    $email = strtolower(trim($email));
    $user = User::query()->where('email', $email)->first();

    if (! $user) {
        $name = $this->ask('Nama administrator');
        $password = $this->secret('Password administrator');
        $data = Validator::validate(
            compact('name', 'email', 'password'),
            ['name' => 'required|string|max:255', 'email' => 'required|email', 'password' => 'required|string|min:12'],
        );
        $user = new User($data);
    }

    $role = $this->option('super') ? 'super_admin' : 'admin';
    DB::transaction(function () use ($user, $role) {
        if ($user->exists) {
            $user = User::query()->lockForUpdate()->findOrFail($user->id);
        }

        $before = $user->exists ? $user->only('role', 'name', 'email') : null;
        $user->forceFill(['role' => $user->role === 'super_admin' ? 'super_admin' : $role, 'email_verified_at' => now()])->save();
        Audit::record('admin_provisioned', 'users', $user->id, $before, $user->only('role', 'name', 'email'));
    });

    $this->info($role === 'super_admin' ? 'Super Admin siap digunakan.' : 'Administrator siap digunakan.');
})->purpose('Menyiapkan akun administrator perizinan');
