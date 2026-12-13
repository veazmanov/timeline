<?php

namespace App\Providers;

use App\Support\NoUsers;
use Illuminate\Support\Facades\Auth;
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
        // No accounts: see App\Support\NoUsers and the "users" provider in config/auth.php.
        Auth::provider('none', fn () => new NoUsers);
    }
}
