<?php

namespace Modules\Ecommerce\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Ecommerce\Entities\Campaign;

class CampaignSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $campaigns = [
            [
                'name'           => 'Flash Sale',
                'subtitle'       => 'Subtitle 1',
                'start_date'     => '2025-07-08',
                'end_date'       => '2025-07-15',
                'addedable_type' => 'Modules\Admin\Entities\User',
                'addedable_id'   => 2,
                'status'         => 'active'
            ],
            [
                'name'           => 'Dashain Sale',
                'subtitle'       => 'Subtitle 1',
                'start_date'     => '2025-08-08',
                'end_date'       => '2025-08-15',
                'addedable_type' => 'Modules\Admin\Entities\User',
                'addedable_id'   => 2,
                'status'         => 'active'
            ],
        ];

        foreach ($campaigns as $campaign) {
            Campaign::create($campaign);
        }
    }
}
