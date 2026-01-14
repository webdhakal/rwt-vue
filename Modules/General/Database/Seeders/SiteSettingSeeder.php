<?php

namespace Modules\General\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\General\Entities\SiteSetting;
use Illuminate\Support\Str;

class SiteSettingSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        SiteSetting::truncate();
        $settings = [
            [
                'uuid'      => Str::uuid(),
                'site_name' => 'Medisafe Supply',
                'slogan'    => 'Lorem ipsum dolor sit amet consectetur adipisicing elit. Harum, praesentium ad eaque iste fugiat odit! Possimus ut suscipit et maxime libero. Voluptatibus possimus repellat totam adipisci cum obcaecati. Pariatur, obcaecati.',
                'email'     => [
                    'primary' => 'web.dhakal@gmail.com',
                    'order'   => 'web.dhakal+order@gmail.com'
                ],
                'phone' => [
                    'primary' => 999999,
                    'order' => 8888
                ],
                'social_links' => [
                    'facebook'  => 'https://facebook.com/mystore',
                    'twitter'   => 'https://twitter.com/mystore',
                    'instagram' => 'https://instagram.com/mystore',
                    'whatsapp'  => 'https://wa.me/1234567890',
                    'linkedin'  => 'https://linkedin.com/mystore',
                    'youtube'   => 'https://youtube.com/mystore',
                ],
                'created_at' => now()
            ]
        ];

        foreach ($settings as $setting) {
            SiteSetting::create($setting);
        }
    }
}
