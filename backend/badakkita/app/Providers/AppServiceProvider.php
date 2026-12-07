<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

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
        Gate::define('manage-content', fn (User $user): bool => $user->role === 'content_admin');
        Gate::define('manage-finance', fn (User $user): bool => $user->role === 'finance_admin');
        Gate::define('manage-users', fn (User $user): bool => in_array($user->role, ['content_admin', 'finance_admin'], true));
    }
}
