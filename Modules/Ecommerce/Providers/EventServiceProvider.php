<?php

namespace Modules\Ecommerce\Providers;

use Modules\Ecommerce\Events\InventoryUpdatedEvent;
use Modules\Ecommerce\Events\ProductStockUpdateEvent;
use Modules\Ecommerce\Listeners\UpdateInventoryListener;
use Modules\Ecommerce\Listeners\ProductStockUpdateListener;
use Illuminate\Foundation\Support\Providers\EventServiceProvider as ServiceProvider;

class EventServiceProvider extends ServiceProvider
{
    /**
     * The event handler mappings for the application.
     *
     * @var array<string, array<int, string>>
     */
    protected $listen = [
        InventoryUpdatedEvent::class => [
            UpdateInventoryListener::class,
        ],
        ProductStockUpdateEvent::class => [
            ProductStockUpdateListener::class,
        ],
    ];

    /**
     * Indicates if events should be discovered.
     *
     * @var bool
     */
    protected static $shouldDiscoverEvents = true;

    /**
     * Configure the proper event listeners for email verification.
     */
    protected function configureEmailVerification(): void {}
}
