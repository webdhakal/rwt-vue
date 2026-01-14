<?php

namespace Modules\Ecommerce\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        DB::table('categories')->truncate();
        Schema::enableForeignKeyConstraints();

        $categories = [
            ['id' => 1, 'name' => 'Protective Wears', 'uuid' => '9680cb42-2dc4-11f0-85bb-b81ea4c29c7a', 'slug' => 'protective-wears', 'parent_id' => null, 'order' => 4, 'type' => 'product', 'status' => 1, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null],
            ['id' => 2, 'name' => 'Medical Consumables', 'uuid' => '9680cb42-2dc4-11f0-85bb-b81ea4c29c7b', 'slug' => 'medical-consumables', 'parent_id' => null, 'order' => 3, 'type' => 'product', 'status' => 1, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null],
            ['id' => 3, 'name' => 'Cleaning and Washroom Supplies', 'uuid' => '9680cb42-2dc4-11f0-85bb-b81ea4c29c7c', 'slug' => 'cleaning-and-washroom-supplies', 'parent_id' => null, 'order' => 2, 'type' => 'product', 'status' => 1, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null],
            ['id' => 4, 'name' => 'Food Packaging and Kitchen Supplies', 'uuid' => '9680cb42-2dc4-11f0-85bb-b81ea4c29c7d', 'slug' => 'food-packaging-and-kitchen-supplies', 'parent_id' => null, 'order' => 1, 'type' => 'product', 'status' => 1, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null],

            ['id' => 5, 'name' => 'Gloves', 'uuid' => '9680cb42-2dc4-11f0-85bb-b81ea4c29c8a', 'slug' => 'gloves', 'parent_id' => 1, 'order' => 0, 'type' => 'product', 'status' => 1, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null],
            ['id' => 6, 'name' => 'Vinyl Gloves', 'uuid' => '9684d5ff-2dc4-11f0-85bb-b81ea4c29c8b', 'slug' => 'vinyl-gloves', 'parent_id' => 5, 'order' => 0, 'type' => 'product', 'status' => 0, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null],
            ['id' => 7, 'name' => 'Nitrile Gloves', 'uuid' => '9684db62-2dc4-11f0-85bb-b81ea4c29c8c', 'slug' => 'nitrile-gloves', 'parent_id' => 5, 'order' => 0, 'type' => 'product', 'status' => 0, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null],
            ['id' => 8, 'name' => 'Latex Gloves', 'uuid' => '9684db62-2dc4-11f0-85bb-b81ea4c29c8d', 'slug' => 'latex-gloves', 'parent_id' => 5, 'order' => 0, 'type' => 'product', 'status' => 0, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null],
            ['id' => 9, 'name' => 'Surgical Gloves', 'uuid' => '9684db62-2dc4-11f0-85bb-b81ea4c29c8e', 'slug' => 'surgical-gloves', 'parent_id' => 5, 'order' => 0, 'type' => 'product', 'status' => 0, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null],
            ['id' => 10, 'name' => 'Household Gloves', 'uuid' => '9684db62-2dc4-11f0-85bb-b81ea4c29c8f', 'slug' => 'household-gloves', 'parent_id' => 5, 'order' => 0, 'type' => 'product', 'status' => 0, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null],

            ['id' => 11, 'name' => 'Head Wear', 'uuid' => '9684dd96-2dc4-11f0-85bb-b81ea4c29c8b', 'slug' => 'head-wear', 'parent_id' => 1, 'order' => 0, 'type' => 'product', 'status' => 1, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null],
            ['id' => 12, 'name' => 'Kitchen and Food Service', 'uuid' => '9684dede-2dc4-11f0-85bb-b81ea4c29c8b', 'slug' => 'kitchen-and-food-service', 'parent_id' => 1, 'order' => 0, 'type' => 'product', 'status' => 1, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null],
            ['id' => 13, 'name' => 'Cleaning', 'uuid' => '9684e1c9-2dc4-11f0-85bb-b81ea4c29c8b', 'slug' => 'cleaning', 'parent_id' => 3, 'order' => 0, 'type' => 'product', 'status' => 1, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null],
            ['id' => 14, 'name' => 'Personal Care', 'uuid' => '96873a53-2dc4-11f0-85bb-b81ea4c29c8b', 'slug' => 'personal-care', 'parent_id' => 4, 'order' => 0, 'type' => 'product', 'status' => 1, 'description' => null, 'created_at' => fake()->dateTimeBetween('-1 year', 'now'), 'updated_at' => null]
        ];

        Schema::disableForeignKeyConstraints();
        DB::table('categories')->insert($categories);
        Schema::enableForeignKeyConstraints();
    }
}
