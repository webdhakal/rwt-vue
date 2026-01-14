<?php

namespace Modules\Ecommerce\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Ecommerce\Entities\Badge;
use Modules\Ecommerce\Enums\BadgeTypeEnum;

class BadgeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $badges = [
            [
                'name'       => 'Best Seller',
                'slug'       => 'best-seller',
                'for'        => 'product',
                'sale_count' => 0,
                'type'       => BadgeTypeEnum::SALES,
                'status'     => true
            ],
            [
                'name'       => 'New Arrival',
                'slug'       => 'new-arrival',
                'for'        => 'product',
                'sale_count' => 0,
                'type'       => BadgeTypeEnum::ARRIVAL,
                'status'     => true
            ],
            [
                'name'       => 'Limited Edition',
                'slug'       => 'limited-edition',
                'for'        => 'product',
                'sale_count' => 0,
                'type'       => BadgeTypeEnum::ARRIVAL,
                'status'     => true
            ],
            [
                'name'       => 'Eco Friendly',
                'slug'       => 'eco-friendly',
                'for'        => 'product',
                'sale_count' => 0,
                'type'       => BadgeTypeEnum::SUSTAINABILITY,
                'status'     => true
            ],
            [
                'name'       => 'Top Rated',
                'slug'       => 'top-rated',
                'for'        => 'product',
                'sale_count' => 0,
                'type'       => BadgeTypeEnum::RATING,
                'status'     => true
            ],
        ];

        foreach ($badges as $badge) {
            Badge::create($badge);
        }
    }
}
