<?php

namespace Modules\Ecommerce\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Ecommerce\Entities\ShippingClass;

class ShippingClassSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $shippingClasses = [
            [
                'name'       => 'Free Shipping',
                'is_default' => true,
                'status'     => true
            ],
            [
                'name'       => 'Standard Shipping',
                'is_default' => false,
                'status'     => true
            ],
            [
                'name'       => 'Express Shipping',
                'is_default' => false,
                'status'     => true
            ],
            [
                'name'       => 'Overnight',
                'is_default' => false,
                'status'     => true
            ],
            [
                'name'       => 'Heavy Item',
                'is_default' => false,
                'status'     => true
            ],
        ];

        foreach ($shippingClasses as $shippingClass) {
            ShippingClass::create($shippingClass);
        }
    }
}
