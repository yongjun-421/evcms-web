<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use App\Models\Admin;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The model to policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        \App\Models\Station::class => \App\Policies\StationPolicy::class,
    ];

    /**
     * Register services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Define a master rule to grant unconditional access to the 'root' admin.
        Gate::before(function (Admin $admin, $ability) {
            if ($admin->role === 'root') {
                return true;
            }
        });

        // Define the 'is-super-admin' gate.
        Gate::define('is-super-admin', function (Admin $admin) {
            return $admin->role === 'super_admin';
        });

        // Define the 'is-white-labelling-admin' gate.
        Gate::define('is-white-labelling-admin', function (Admin $admin) {
            return $admin->role === 'wl_admin';
        });

        // Define a composite gate for managing admins.
        Gate::define('is-root-or-super-admin', function (Admin $admin) {
            return in_array($admin->role, ['root', 'super_admin']);
        });
    }
}
