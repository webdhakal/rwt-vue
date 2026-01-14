<?php

namespace App\Actions\Wallet;

use Modules\Ecommerce\Entities\Order;
use Modules\Ecommerce\Enums\PaymentMethodEnum;

class DeductWalletBalanceOnOrder
{
    /**
     * Deduct order amount from the site's wallet or parent wallet.
     */
    public function handle(Order $order): void
    {
        $site = request()->auth?->currentSite;

        if (!$site) {
            return; // No site, nothing to deduct
        }

        // Only deduct if payment method is CREDIT
        if ($order->payment_method !== PaymentMethodEnum::CREDIT->value) {
            return;
        }

        // Use current site if it has wallet, else parent
        $walletSite = $site->has_active_wallet ? $site : $site->parent;

        if (!$walletSite) {
            // Optionally: throw exception if no wallet found
            throw new \Exception('No wallet available for deduction.');
        }

        $walletSite->forceWithdraw(
            amount: $order->grand_total,
            walletName: $walletSite->walletName()
        );
    }
}
