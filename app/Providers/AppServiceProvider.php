<?php

namespace App\Providers;
use Illuminate\Support\Facades\URL;
use App\Auth\AccountUserProvider;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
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

        Auth::provider('account-users', fn ($app, array $config) => new AccountUserProvider($app['hash'], $config['model']));

        Gate::define('view-user-dashboard', fn (User $user): bool =>
            $user->role === 'user' && $user->disabled_at === null
        );

        Gate::define('view-contractor-dashboard', fn (User $user): bool =>
            $user->role === 'contractor_admin' && $user->canAuthenticate()
        );

        Gate::define('view-super-admin-dashboard', fn (User $user): bool =>
            $user->role === 'super_admin' && $user->disabled_at === null
        );
        if ($this->app->environment('production')) {
        URL::forceScheme('https');
    }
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
