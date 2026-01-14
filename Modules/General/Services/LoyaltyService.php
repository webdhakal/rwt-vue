<?php

namespace Modules\General\Services;

use Modules\General\Entities\LoyaltyPoint;
use Modules\General\Entities\LoyaltyPointBalance;
use Modules\General\Entities\LoyaltyTransaction;
use Modules\General\Entities\MembershipTier;
use Modules\General\Enums\LoyaltyTransactionTypeEnum;

class LoyaltyService
{
    public function calculatePoints($loyaltyable, $amountSpent)
    {
        $baseCurrency = getCurrency();

        $currency = $loyaltyable->currencyUser->currency->code ?? 'LKR';
        $conversionRate = getConversionRate($currency, $baseCurrency);
        $amountInBaseCurrency = $amountSpent * $conversionRate;

        $pointsPerThousand = $loyaltyable->membershipTier->points_per_thousand ?? 5;
        return floor(($amountInBaseCurrency / 1000) * $pointsPerThousand);
    }

    public function awardPoints($loyaltyable, $points, $amountSpent, $order)
    {
        $baseCurrency = getCurrency();
        $currency = $loyaltyable->currency->code ?? 'LKR';
        $conversionRate = getConversionRate($currency, $baseCurrency);
        return LoyaltyTransaction::create([
            'loyaltyable_type'   => get_class($order),
            'loyaltyable_id'     => $order->id,
            'type'               => LoyaltyTransactionTypeEnum::EARN->value,
            'points'             => $points,
            'amount_spent'       => $amountSpent * $conversionRate,
            'currency'           => $currency,
            'exchange_rate'      => $conversionRate,
            'referenceable_type' => get_class($loyaltyable),
            'referenceable_id'   => $loyaltyable->id,
            'expires_at'         => now()->addYears((int) get_static_option('loyalty_points_expiration', 2)),
        ]);
    }

    // public function updateBalance($loyaltyable, $points)
    // {
    //     $balance = LoyaltyPointBalance::firstOrCreate([
    //         'user_id' => $loyaltyable->id,
    //         'user_type' => get_class($loyaltyable),
    //     ]);

    //     $balance->increment('current_points', $points);
    // }

    // public function updateMembershipTier($loyaltyable)
    // {
    //     $userPoint = LoyaltyPointBalance::where([
    //         'user_id' => $loyaltyable->id,
    //         'user_type' => get_class($loyaltyable)
    //     ])->first();

    //     $newTier = MembershipTier::orderBy('point', 'desc')->firstWhere('point', '<=', $userPoint->current_points)?->name;

    //     if ($loyaltyable->membership_tier !== $newTier) {
    //         $loyaltyable->membership_tier = $newTier;
    //         $loyaltyable->save();
    //     }
    // }

    public static function redeemPoints($loyaltyable, $data, $type = "order")
    {
        $pointsUsed = $data['points_used'] ?? 0;

        if ($pointsUsed <= 0 || !$loyaltyable) {
            return $data; // No change
        }

        $currency = getCurrency();
        $redemptionRate = (int) get_static_option('loyalty_points_redemption_per_use', 100);
        $discountFromPoints = $pointsUsed * $redemptionRate;

        $currentTotal = $data['total_amount'] ?? 0;
        $currentDiscount = $data['discount_amount'] ?? 0;

        $newDiscountAmount = $currentDiscount + $discountFromPoints;
        $newTotal = max(0, $currentTotal - $discountFromPoints);

        // Check balance
        // $balance = LoyaltyPointBalance::firstOrCreate([
        //     'user_id' => $loyaltyable->id,
        //     'user_type' => get_class($loyaltyable)
        // ]);

        // if ($balance->current_points < $pointsUsed) {
        //     throw new \Exception('Insufficient loyalty points.');
        // }

        // $balance->decrement('current_points', (int) $pointsUsed);

        $loyaltyPoint = LoyaltyPoint::create([
            'loyaltyable_id' => $loyaltyable->id,
            'loyaltyable_type' => get_class($loyaltyable),
            'type' => LoyaltyTransactionTypeEnum::REDEEM->value,
            'points' => $pointsUsed,
            'amount_spent' => $discountFromPoints,
            'currency' => $currency,
        ]);

        $data['total_amount'] = $newTotal;
        $data['discount_amount'] = $newDiscountAmount;
        $data['is_point_payment'] = true;
        $data['currency'] = $currency;
        $data['loyaltyPoint'] = $loyaltyPoint;

        return $data;
    }


    public static function getLoyaltySummary($user)
    {
        $totalPoints = $user->loyaltyPointBalance->current_points ?? 0;
        return [
            'total_points' => (float) $totalPoints,
            'membership_tier' => $user->membership_tier,
            // 'product_loyalty' => [
            //     'total_points' => (float) $productPoints,
            //     'total_amount_spent' => (float) $productAmountSpent,
            // ],
            // 'service_loyalty' => [
            //     'total_points' => (float) $servicePoints,
            //     'total_amount_spent' => (float) $serviceAmountSpent,
            // ],
        ];
    }
}
