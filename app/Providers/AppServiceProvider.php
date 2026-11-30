<?php

namespace App\Providers;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        Gate::define('delete-own-account', fn (User $user) => ! in_array($user->role, ['permission_admin', 'guard'], true));
        Gate::define('manage-master', fn (User $user) => in_array($user->role, ['admin', 'super_admin'], true));
        Gate::define('permission', fn (User $user) => in_array($user->role, ['admin', 'super_admin', 'permission_admin'], true));
        Gate::define('gate', fn (User $user) => in_array($user->role, ['admin', 'super_admin', 'guard'], true));
        Gate::define('view-scans', fn (User $user) => in_array($user->role, ['admin', 'super_admin', 'operator'], true));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
