<?php

namespace Modules\Ecommerce\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Modules\Ecommerce\Entities\Size;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\DB;

class SizeSeeder extends Seeder
{
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        DB::table('sizes')->truncate();
        Schema::enableForeignKeyConstraints();

        $faker = Faker::create();
        $sizes = [];

        // Fixed sizes
        $fixedSizes = [
            ['name' => 'SM', 'size_code' => 'SM', 'slug' => 'sm'],
            ['name' => 'L', 'size_code' => 'L', 'slug' => 'l'],
            ['name' => 'S', 'size_code' => 'S', 'slug' => 's'],
        ];

        foreach ($fixedSizes as $size) {
            $sizes[] = array_merge($size, [
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // Additional random sizes
        $randomSizeOptions = ['XS', 'M', 'XL', 'XXL', '3XL', '4XL'];
        for ($i = 0; $i < 7; $i++) { // 7 more to reach 10 total
            $name      = $faker->randomElement($randomSizeOptions);
            $sizeCode  = strtoupper($name);
            $slug      = strtolower(str_replace(' ', '-', $name));
            $createdAt = now()->modify("+$i minutes");
            $updatedAt = (clone $createdAt)->modify("+15 seconds");

            $sizes[] = [
                'name'       => $name,
                'size_code'  => $sizeCode,
                'slug'       => $slug,
                'created_at' => $createdAt,
                'updated_at' => $updatedAt
            ];
        }

        foreach ($sizes as $size) {
            Size::updateOrCreate(
                ['slug' => $size['slug']],
                $size
            );
        }
    }
}
