<?php

namespace Modules\Ecommerce\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Faker\Factory as Faker;

class ProductReviewSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $faker = Faker::create();

        // Optional: Clear existing data (uncomment if needed)
        // DB::table('product_reviews')->truncate();

        // Define sample reviews for products (IDs 1–10)
        $reviews = [];
        for ($i = 1; $i <= 20; $i++) {
            $productId = $faker->numberBetween(1, 5); // Random product ID from 1–10

            $reviews[] = [
                'uuid'       => Str::uuid(),
                'product_id' => $productId,
                'user_id'    => null,
                'status'     => true,
                'rating'     => $faker->randomFloat(1, 1.0, 5.0),
                'comment'    => $faker->boolean(80) ? $faker->paragraphs($faker->numberBetween(1, 3), true) : null,
                'created_at' => $faker->dateTimeBetween('-1 year', 'now'),
                'updated_at' => $faker->dateTimeBetween('-1 year', 'now'),
            ];
        }

        // Insert reviews
        DB::table('product_reviews')->insert($reviews);
    }
}
