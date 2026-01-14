<?php

namespace Modules\Ecommerce\Events;

use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PresenceChannel;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcast;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class InventoryUpdatedEvent
{
    use Dispatchable, SerializesModels;

    public $productVariant;
    public $action; // 'Add', 'Update', 'OrderPlaced', 'OrderUpdated'
    public $quantity;

    public function __construct($productVariant, $action, $quantity = null)
    {
        $this->productVariant = $productVariant;
        $this->action         = $action;
        $this->quantity       = $quantity;
    }

    /**
     * Get the channels the event should be broadcast on.
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel('channel-name'),
        ];
    }
}
