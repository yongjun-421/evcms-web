<?php

namespace App\Providers;

use App\Events\ChargingStartedEvent;
use App\Events\ChargingProgressEvent;
use App\Events\ChargingCompleteEvent;
use App\Events\ChargingInterruptedEvent;
use App\Listeners\ChargingEventListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event listener mappings for the application.
     *
     * @var array<class-string, array<int, class-string>>
     */
    protected $listen = [
        ChargingStartedEvent::class => [
            ChargingEventListener::class . '@handleChargingStarted',
        ],
        ChargingProgressEvent::class => [
            ChargingEventListener::class . '@handleChargingProgress',
        ],
        ChargingCompleteEvent::class => [
            ChargingEventListener::class . '@handleChargingComplete',
        ],
        ChargingInterruptedEvent::class => [
            ChargingEventListener::class . '@handleChargingInterrupted',
        ],
    ];

    /**
     * Register any events for your application.
     */
    public function boot(): void
    {
        //
    }

    /**
     * Determine if events and listeners should be automatically discovered.
     */
    public function shouldDiscoverEvents(): bool
    {
        return false;
    }
}
