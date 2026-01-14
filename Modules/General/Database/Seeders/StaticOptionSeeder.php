<?php

namespace Modules\General\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Modules\General\Entities\StaticOption;

class StaticOptionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // $staticOptions = [
        //     [
        //         'option_name'  => 'site_force_ssl_redirection',
        //         'option_value' => 'on',
        //         'created_at'   => now()
        //     ],
        //     [
        //         'option_name'  => 'google_calendar_id',
        //         'option_value' => config('services.google_calendar_id') ?? null,
        //         'created_at'   => now()
        //     ],
        //     [
        //         'option_name'  => 'site_country',
        //         'option_value' => 'LK',
        //         'created_at'   => now()
        //     ],
        //     [
        //         'option_name'  => 'stock_count',
        //         'option_value' => '10',
        //         'created_at'   => now()
        //     ],
        //     [
        //         'option_name'  => 'loyalty_points_rate_per_use',
        //         'option_value' => '1000', // Earn 1 point per 1,000 LKR spent 
        //         'created_at'   => now(),
        //         'updated_at'   => now(),
        //     ],
        //     [
        //         'option_name'  => 'loyalty_points_per_unit',
        //         'option_value' => '5', // Earn 5 points per 1,000 LKR spent 
        //         'created_at'   => now(),
        //         'updated_at'   => now(),
        //     ],
        //     [
        //         'option_name'  => 'loyalty_points_minimum_spend_amount',
        //         'option_value' => '1000', // Minimum spend amount to earn loyalty points
        //         'created_at'   => now(),
        //         'updated_at'   => now(),
        //     ],
        //     [
        //         'option_name'  => 'loyalty_points_redemption_per_use',
        //         'option_value' => '100', // Redeem 1 point for 100 LKR discount 
        //         'created_at'   => now(),
        //         'updated_at'   => now(),
        //     ],
        //     [
        //         'option_name'  => 'referral_points_per_invite',
        //         'option_value' => '100', // Award 100 points per successful referral invite 
        //         'created_at'   => now(),
        //         'updated_at'   => now(),
        //     ],
        //     [
        //         'option_name'  => 'referral_free_service_threshold',
        //         'option_value' => '5', // Free service awarded after 5 successful referrals 
        //         'created_at'   => now(),
        //         'updated_at'   => now(),
        //     ],
        //     [
        //         'option_name'  => 'referral_additional_discount_rate',
        //         'option_value' => '5', // 5% discount per additional referral beyond 5 
        //         'created_at'   => now(),
        //         'updated_at'   => now(),
        //     ],
        //     [
        //         'option_name'  => 'referral_max_free_service_amount',
        //         'option_value' => '5000', // Max LKR value for free service
        //         'created_at'   => now(),
        //         'updated_at'   => now(),
        //     ],
        //     [
        //         'option_name'  => 'loyalty_points_expiration',
        //         'option_value' => '2', // Points expire after 2 years
        //         'created_at'   => now(),
        //         'updated_at'   => now(),
        //     ],
        //     [
        //         'option_name'  => 'referral_points_expiration',
        //         'option_value' => '2', // Points expire after 2 years
        //         'created_at'   => now(),
        //         'updated_at'   => now(),
        //     ],
        // ];

        StaticOption::truncate();

        $staticOptions = [
            [
                'option_name'  => 'max_order_total_for_shipping_charge',
                'option_value' => '5000',
                'created_at'   => now()
            ],
            [
                'option_name'  => 'stock_count',
                'option_value' => '10',
                'created_at'   => now()
            ],
            [
                'option_name'  => 'tax_percentage',
                'option_value' => '10',
                'created_at'   => now()
            ]
        ];

        collect($staticOptions)->each(function ($option) {
            StaticOption::updateOrCreate(
                ['option_name' => $option['option_name']],
                [
                    'option_value' => $option['option_value'],
                    'created_at'   => $option['created_at'],
                    'updated_at'   => now()
                ]
            );
        });
    }
}
