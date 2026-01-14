<?php

namespace Modules\General\Listeners;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Modules\General\Events\HandleLoyaltyTransactionEvent;
use Modules\General\Services\LoyaltyService;

class HandleLoyaltyTransactionListener
{
    protected $loyaltyService;

    public function __construct(LoyaltyService $loyaltyService)
    {
        $this->loyaltyService = $loyaltyService;
    }

    public function handle(HandleLoyaltyTransactionEvent $event): void
    {
        $loyaltyable = $event->loyaltyable;
        $amountSpent = $event->amountSpent;
        $order       = $event->order;

        // if (!isset($loyaltyable->is_member) || $amountSpent <= 0) {
        //     Log::info('Loyalty point calculation skipped', [
        //         'is_member'    => $loyaltyable->is_member,
        //         'amount_spent' => $amountSpent,
        //     ]);
        //     return;
        // }

        $points = $this->loyaltyService->calculatePoints($loyaltyable, $amountSpent);

        if ($points > 0) {
            $trx = $this->loyaltyService->awardPoints($loyaltyable, $points, $amountSpent, $order);
            // $this->loyaltyService->updateBalance($loyaltyable, $points);
        }
    }
}
