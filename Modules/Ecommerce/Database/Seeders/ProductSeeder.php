<?php

namespace Modules\Ecommerce\Database\Seeders;

use App\Enums\UserRoleEnum;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\Schema;
use Modules\Ecommerce\Enums\ProductStatusEnum;

class ProductSeeder extends Seeder
{
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        DB::table('product_variants')->truncate();
        DB::table('products')->truncate();
        Schema::enableForeignKeyConstraints();

        $faker = Faker::create();

        // Fetch existing IDs for foreign keys (brands, colors, sizes, vendors)
        $brandIds  = DB::table('brands')->pluck('id')->toArray();
        $colorIds  = DB::table('colors')->pluck('id')->toArray();
        $sizeIds   = DB::table('sizes')->pluck('id')->toArray();
        $badgeIds   = DB::table('badges')->pluck('id')->toArray();

        for ($i = 1; $i <= 10; $i++) {
            $hasVariant = $faker->boolean(60); // 70% chance product has variants
            $name = $faker->unique()->words(3, true);
            $slug = Str::slug($name) . '-' . Str::random(5);
            $code = strtoupper(Str::random(8));

            $productId = DB::table('products')->insertGetId([
                'uuid'              => Str::uuid(),
                'sku'               => strtolower(Str::random(6)),
                'name'              => ucfirst($name),
                'slug'              => $slug,
                'brand_id'          => $faker->randomElement($brandIds) ?? null,
                'code'              => $code,
                'has_variant'       => $hasVariant,
                'status'            => $faker->randomElement(ProductStatusEnum::cases()),
                'addedable_type'    => 'Modules\Admin\Entities\User',
                'addedable_id'      => 1,
                'badge_id'          => $faker->randomElement($badgeIds) ?? null,
                'summary'           => $faker->sentence(8),
                'short_description' => $faker->sentence(8),
                'description'       => $faker->paragraph(4),
                'specifications'    => json_encode([
                    'Weight' => $faker->randomFloat(2, 0.1, 10) . ' kg',
                    'Material' => $faker->word
                ]),
                'features'       => json_encode($faker->words(5)),
                'user_id'      => null,
                'custom_fields'  => json_encode(['warranty' => $faker->randomElement(['6 months', '1 year', '2 years'])]),
                'created_at'     => now()->subDays($i), // change to random date with value of $i
                'updated_at'     => now()->subDays($i)->addHours($i),
            ]);

            if ($hasVariant) {
                // Create 1 to 4 variants per product
                $variantCount = $faker->numberBetween(3, 6);

                for ($j = 0; $j < $variantCount; $j++) {
                    DB::table('product_variants')->insert([
                        'uuid'           => Str::uuid(),
                        'product_id'     => $productId,
                        'color_id'       => $faker->randomElement($colorIds) ?? null,
                        'size_id'        => $faker->randomElement($sizeIds) ?? null,
                        'price'          => $faker->randomFloat(2, 10, 200),
                        'base_price'     => $faker->randomFloat(2, 5, 100),
                        'cost_per_item'  => $faker->randomFloat(2, 5, 150),
                        'previous_price' => $faker->randomFloat(2, 5, 150),
                        'unit_weight'    => $faker->randomFloat(2, 0.1, 10),
                        'sku_suffix'     => $faker->unique()->ean13(),
                        'status'         => $faker->boolean(90),
                        'is_backorder'   => $faker->boolean(90),
                        'stock'          => $faker->numberBetween(0, 100),
                        'created_at'     => now()->subDays($i),
                        'updated_at'     => now()->subDays($i)->addHours($i),
                    ]);
                }
            } else {
                DB::table('product_variants')->insert([
                    'uuid'           => Str::uuid(),
                    'product_id'     => $productId,
                    'color_id'       => null,
                    'size_id'        => null,
                    'price'          => $faker->randomFloat(2, 10, 200),
                    'base_price'     => $faker->randomFloat(2, 5, 100),
                    'cost_per_item'  => $faker->randomFloat(2, 5, 150),
                    'previous_price' => $faker->randomFloat(2, 5, 150),
                    'unit_weight'    => $faker->randomFloat(2, 0.1, 10),
                    'status'         => $faker->boolean(90),
                    'stock'          => $faker->numberBetween(0, 100),
                    'created_at'     => now()->subDays($i),
                    'updated_at'     => now()->subDays($i)->addHours($i),
                ]);
            }
        }
    }
}
