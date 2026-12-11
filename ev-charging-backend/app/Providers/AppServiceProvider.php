<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Register OCPP services as singletons
        // These need to be singletons because they maintain state:
        // - OcppCommandService: tracks WebSocket connections and pending responses
        // - ChargingSessionService: manages active charging sessions
        
        $this->app->singleton(\App\Services\Ocpp\OcppCommandService::class);
        $this->app->singleton(\App\Services\Ocpp\ChargingSessionService::class);
        
        // Register AuditContext as singleton
        // This service stores request-scoped audit context that can be accessed
        // by model observers to include HTTP context in audit logs
        $this->app->singleton(\App\Services\Admin\AuditContext::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {

    }
}
