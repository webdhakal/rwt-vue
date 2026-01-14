<?php

namespace Modules\Ecommerce\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Modules\Ecommerce\Entities\Color;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\DB;

class ColorSeeder extends Seeder
{
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        DB::table('colors')->truncate();
        Schema::enableForeignKeyConstraints();

        $faker = Faker::create();
        $colors = [];

        for ($i = 0; $i < 10; $i++) {
            $name      = $faker->safeColorName();
            $colorCode = $faker->hexColor();
            $slug      = strtolower(str_replace(' ', '-', $name));
            $createdAt = now()->modify("+$i minutes");
            $updatedAt = (clone $createdAt)->modify("+15 seconds");

            $colors[] = [
                'name'       => $name,
                'color_code' => $colorCode,
                'slug'       => $slug,
                'created_at' => $createdAt,
                'updated_at' => $updatedAt
            ];
        }

        foreach ($colors as $color) {
            Color::updateOrCreate(
                ['slug' => $color['slug']],
                $color
            );
        }
    }
}
