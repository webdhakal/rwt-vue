<?php

namespace Modules\General\Services;

use Modules\General\Entities\ReferralProfile;
use Modules\General\Entities\ReferralPoint;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ReferralService
{
    public function createReferralProfile($model, $referral)
    {
        try {
            if ($referral && $referral->referralProfile) {
                $referralProfile = $referral->referralProfile;

                $referralPoint = $referralProfile->referralPoints()->create([
                    'type' => 'award',
                    'points' => get_static_option('referral_points_per_invite', 100),
                    'referee_id' => $model->id,
                    'referee_type' => get_class($model),
                    'currency' => $model->currency->currency_code ?? 'LKR',
                ]);

                $referralProfile->increment('successful_referrals');
                $referralProfile->increment('points', get_static_option('referral_points_per_invite', 100));
            }

            return ReferralProfile::create([
                'referrable_id' => $model->id,
                'referrable_type' => get_class($model),
                'code' => $this->generateUniqueCode($model),
                'points' => 0,
                'successful_referrals' => 0,
                'free_services_earned' => 0,
                'total_discounts' => 0,
            ]);
        } catch (\Exception $e) {
            Log::error('Failed to create referral profile for user ID ' . $model->id . ': ' . $e->getMessage());
            return null;
        }
    }

    public function calculatePotentialDiscount($user, $servicePrice, $currency = 'LKR', $isFreeServiceEligible = false)
    {
        try {
            $result = [
                'original_price' => $servicePrice,
                'currency' => $currency,
                'discount_amount' => 0,
                'discount_type' => null,
                'final_price' => $servicePrice,
                'message' => 'No discounts available',
            ];

            $isFirstBooking = $user->appointments()->count() === 0;
            $profile = $user->referralProfile;

            if (!$profile) {
                Log::error("No referral profile found for user ID {$user->id}");
                return $result;
            }

            $hasFreeService = $profile->free_services_earned > 0;
            $freeServiceThreshold = get_static_option('referral_free_service_threshold', 5);

            if ($profile->successful_referrals <= $freeServiceThreshold) {
                $isFreeServiceEligible = true;
                $result['message'] = 'Eligible for a free service (up to 5,000 LKR)';
            }

            // First booking discount
            if ($isFirstBooking && $user->is_member && $user->referred_by_id) {
                $discountRate = get_static_option('referral_discount_rate', 5);
                $discountAmount = $servicePrice * ($discountRate / 100);

                return [
                    ...$result,
                    'discount_amount' => $discountAmount,
                    'discount_type' => 'referee_discount',
                    'final_price' => $servicePrice - $discountAmount,
                    'message' => "First visit referral discount: {$discountRate}% off",
                ];
            }

            // Free service logic
            if ($servicePrice <= get_static_option('referral_max_free_service_amount', 5000) && $isFreeServiceEligible && $hasFreeService) {
                return [
                    ...$result,
                    'discount_amount' => $servicePrice,
                    'discount_type' => 'free_service',
                    'final_price' => 0,
                    'message' => 'Eligible for a free service (up to 5,000 LKR)',
                ];
            }

            // Referrer additional discount
            if ($isFreeServiceEligible && $profile->successful_referrals >= $freeServiceThreshold) {
                $rate = $profile->additional_discount_rate ?? 0;
                if ($rate > 0) {
                    $discountAmount = $servicePrice * ($rate / 100);
                    return [
                        ...$result,
                        'discount_amount' => $discountAmount,
                        'discount_type' => 'referrer_discount',
                        'final_price' => $servicePrice - $discountAmount,
                        'message' => "Referral discount: {$rate}% off for successful referrals",
                    ];
                }
            }

            return $result;
        } catch (\Exception $e) {
            Log::error("Failed to calculate potential discount: " . $e->getMessage());
            return [
                'original_price' => $servicePrice,
                'currency' => $currency,
                'discount_amount' => 0,
                'discount_type' => null,
                'final_price' => $servicePrice,
                'message' => 'Error calculating discount',
            ];
        }
    }

    public function applyReferralDiscountsFromPreview($user, $booking)
    {
        try {
            $discountPreview = $this->calculatePotentialDiscount(
                $user,
                $booking->total,
                $booking->currency,
                $booking->service->is_free_service_eligible ?? false
            );

            if ($discountPreview['discount_amount'] <= 0 || !$discountPreview['discount_type']) {
                Log::info("No applicable referral discount for booking ID {$booking->id}");
                return false;
            }

            $profile = $user->referralProfile;
            if (!$profile) {
                throw new \Exception("Referral profile not found for user ID {$user->id}");
            }

            // Apply discount in DB
            if ($discountPreview['discount_type'] === 'free_service') {
                $profile->decrement('free_services_earned');
            } elseif ($discountPreview['discount_type'] === 'referrer_discount') {
                $profile->increment('total_discounts', $discountPreview['discount_amount']);
            }

            // Store usage record
            ReferralPoint::create([
                'referral_profile_id' => $profile->id,
                'points' => 0,
                'discount_amount' => $discountPreview['discount_amount'],
                'currency' => $discountPreview['currency'],
                'type' => $discountPreview['discount_type'],
                'appointment_id' => $booking->id,
            ]);

            Log::info("Referral benefit applied for booking ID {$booking->id}");

            return $discountPreview;
        } catch (\Exception $e) {
            Log::error("Failed to apply referral discount: " . $e->getMessage());
            return false;
        }
    }


    public function generateUniqueCode($model)
    {
        do {
            $name = preg_replace('/[^A-Za-z]/', '', $model->name ?? 'USER');
            $namePart = strtoupper(substr($name, 0, 3));
            if (strlen($namePart) < 3) {
                $namePart .= strtoupper(Str::random(3 - strlen($namePart)));
            }
            $numberPart = str_pad(random_int(0, 999), 3, '0', STR_PAD_LEFT);
            $code = "{$namePart}{$numberPart}";
        } while (ReferralProfile::where('code', $code)->exists());
        return $code;
    }

    public static function getReferralSummary($user)
    {
        $profile = $user->referralProfile;

        return $profile ? [
            'successful_referrals' => $profile->successful_referrals,
            'free_services_earned' => $profile->free_services_earned,
            'points' => $profile->points,
            'additional_discount_rate' => $profile->additional_discount_rate,
            'total_discounts' => $profile->total_discounts,
        ] : [
            'successful_referrals' => 0,
            'free_services_earned' => 0,
            'points' => 0,
            'additional_discount_rate' => 0,
            'total_discounts' => 0,
        ];
    }
}
