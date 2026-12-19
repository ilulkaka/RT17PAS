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

    public function boot(): void
    {

        Gate::define('role-admin', function (User $user) {
            return $user->hasRole('admin');
        });

        Gate::define('sect-pengurus', function (User $user) {
            return $user->departments->contains('section', 'PENGURUS');
        });
        

    }
}
