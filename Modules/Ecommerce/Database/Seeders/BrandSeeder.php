<?php

namespace Modules\Ecommerce\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Ecommerce\Entities\Brand;
use Ramsey\Uuid\Nonstandard\Uuid;

class BrandSeeder extends Seeder
{
    public function run()
    {
        Schema::disableForeignKeyConstraints();
        DB::table('brands')->truncate();
        Schema::enableForeignKeyConstraints();

        $brands = [];
        $descriptions = ['branded product', 'premium brand', 'eco-friendly', 'luxury item', 'affordable gear'];

        for ($i = 0; $i < 20; $i++) {
            $uuid        = Uuid::uuid4()->toString();
            $name        = 'Brand' . str_pad($i + 1, 2, '0', STR_PAD_LEFT);
            $slug        = strtolower(str_replace(' ', '-', $name));
            $description = $descriptions[array_rand($descriptions)];
            $status      = 1;
            $createdAt   = now();
            $updatedAt   = now();

            $brands[] = [
                'uuid'        => $uuid,
                'name'        => $name,
                'slug'        => $slug,
                'description' => $description,
                'status'      => $status,
                'created_at'  => $createdAt,
                'updated_at'  => $updatedAt,
            ];
        }

        foreach ($brands as $brand) {
            Brand::updateOrCreate(
                ['uuid' => $brand['uuid']],
                $brand
            );
        }
    }
}
