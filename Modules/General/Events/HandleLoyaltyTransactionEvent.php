<?php

namespace Modules\General\Events;

use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class HandleLoyaltyTransactionEvent
{
    use Dispatchable, SerializesModels;

    public $loyaltyable;
    public $amountSpent;
    public $order;
    public $item;

    public function __construct($loyaltyable, $amountSpent, $order)
    {
        $this->loyaltyable = $loyaltyable;
        $this->amountSpent = $amountSpent;
        $this->order       = $order;
    }
}
