<?php

namespace Modules\Ecommerce\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Modules\Ecommerce\Entities\Color;
use Faker\Factory as Faker;
use Illuminate\Support\Facades\DB;
use Modules\Ecommerce\Entities\Attribute;
use Modules\Ecommerce\Entities\AttributeValue;

class AttributeSeeder extends Seeder
{
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        DB::table('attributes')->truncate();
        DB::table('attribute_values')->truncate();
        Schema::enableForeignKeyConstraints();

        // -----------------------------
        // COLOR ATTRIBUTE
        // -----------------------------
        $color = Attribute::create([
            'name'   => 'Color',
            'active' => true,
        ]);

        $colors = [
            ['text' => 'Red',   'code' => '#FF0000'],
            ['text' => 'Blue',  'code' => '#0000FF'],
            ['text' => 'Green', 'code' => '#00FF00'],
            ['text' => 'Black', 'code' => '#000000'],
        ];

        foreach ($colors as $colorValue) {
            AttributeValue::create([
                'attribute_id' => $color->id,
                'custom_fields' => [
                    'text' => $colorValue['text'],
                    'code' => $colorValue['code'],
                ],
            ]);
        }

        // -----------------------------
        // SIZE ATTRIBUTE
        // -----------------------------
        $size = Attribute::create([
            'name'   => 'Size',
            'active' => true,
        ]);

        $sizes = [
            ['text' => 'Small',  'code' => 'S'],
            ['text' => 'Medium', 'code' => 'M'],
            ['text' => 'Large',  'code' => 'L'],
            ['text' => 'XL',     'code' => 'XL'],
        ];

        foreach ($sizes as $sizeValue) {
            AttributeValue::create([
                'attribute_id' => $size->id,
                'custom_fields' => [
                    'text' => $sizeValue['text'],
                    'code' => $sizeValue['code'],
                ],
            ]);
        }
    }
}
