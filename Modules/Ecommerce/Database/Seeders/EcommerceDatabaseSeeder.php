<?php

namespace Modules\Ecommerce\Database\Seeders;

use Attribute;
use Illuminate\Database\Seeder;

class EcommerceDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $this->call([
            ShippingClassSeeder::class,
            // BrandSeeder::class,
            // BadgeSeeder::class,
            // CategorySeeder::class,
            // ColorSeeder::class,
            // SizeSeeder::class,
            AttributeSeeder::class,
            // ProductSeeder::class,
            // CampaignSeeder::class,
            // ProductReviewSeeder::class,
        ]);
    }
}
