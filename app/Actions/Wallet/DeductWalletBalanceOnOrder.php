<?php

namespace App\Actions\Wallet;

use Modules\Admin\Entities\Company;
use Modules\Ecommerce\Entities\Order;
use Modules\Ecommerce\Enums\PaymentMethodEnum;

class DeductWalletBalanceOnOrder
{
    /**
     * Deduct order amount from the site's wallet or parent wallet.
     */
    public function handle(Order $order): void
    {
        // Only CREDIT payments affect wallet
        if (strtolower($order->payment_method) !== PaymentMethodEnum::CREDIT->value) {
            return;
        }

        $user = request()->auth;
        $currentSite = $user?->currentSite;

        // Resolve base site
        $site = $order->site ?? $currentSite;

        if (!$site) {
            return;
        }

        $walletSite = $this->resolveWalletSite(
            site: $site,
            currentSite: $currentSite,
            hasCompany: (bool) $user?->company,
        );

        if (!$walletSite) {
            throw new \Exception('Insufficient wallet balance or no active wallet found.');
        }

        $walletSite->forceWithdraw(
            amount: $order->grand_total,
            walletName: $walletSite->walletName()
        );
    }

    protected function resolveWalletSite(
        Company $site,
        ?Company $currentSite,
        bool $hasCompany,
    ): ?Company {
        // 1️⃣ Order site has priority
        if ($site->has_active_wallet) {
            return $site;
        }

        // 2️⃣ Auth user has company → use current site
        if ($hasCompany && $currentSite?->has_active_wallet) {
            return $currentSite;
        }

        // 3️⃣ Fallback → current site parent
        if ($currentSite?->parent?->has_active_wallet) {
            return $currentSite->parent;
        }

        return null;
    }
}
