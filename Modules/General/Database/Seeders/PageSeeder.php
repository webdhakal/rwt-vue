<?php

namespace Modules\General\Database\Seeders;

use Illuminate\Database\Seeder;
use Carbon\Carbon;
use Illuminate\Support\Facades\Schema;
use Modules\General\Entities\Page;
use Modules\General\Entities\PageSection;

class PageSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Schema::disableForeignKeyConstraints();
        PageSection::truncate();
        Page::truncate();
        Schema::enableForeignKeyConstraints();

        // Create Homepage
        $homepage = Page::create([
            'name'         => 'Welcome to Our Website',
            'slug'         => 'home',
            'description'  => 'This is our homepage with dynamic content sections',
            'content'      => 'Main homepage content goes here',
            'template'     => 'homepage',
            'status'       => 'published',
            'is_homepage'  => true,
            'order'        => 0,
            'published_at' => Carbon::now(),
        ]);

        // Add sections to homepage
        $homepage->sections()->createMany([
            [
                'section_type' => 'hero',
                'title' => 'Welcome to Innovation',
                'subtitle' => 'Building the future, one line of code at a time',
                'content' => 'We create amazing digital experiences',
                'data' => [
                    'background_image' => '/images/hero-bg.jpg',
                    'button_text' => 'Get Started',
                    'button_link' => '/contact',
                ],
                'settings' => [
                    'height' => 'full',
                    'alignment' => 'center',
                    'overlay_opacity' => 0.5,
                ],
                'order' => 1,
                'is_active' => true,
            ],
            [
                'section_type' => 'features',
                'title' => 'Our Features',
                'subtitle' => 'What makes us different',
                'data' => [
                    'features' => [
                        [
                            'icon' => 'rocket',
                            'title' => 'Fast Performance',
                            'description' => 'Lightning-fast loading times',
                        ],
                        [
                            'icon' => 'shield',
                            'title' => 'Secure',
                            'description' => 'Enterprise-grade security',
                        ],
                        [
                            'icon' => 'users',
                            'title' => 'User Friendly',
                            'description' => 'Intuitive interface design',
                        ],
                    ],
                ],
                'settings' => [
                    'columns' => 3,
                    'background' => '#f8f9fa',
                ],
                'order' => 2,
                'is_active' => true,
            ],
            [
                'section_type' => 'cta',
                'title' => 'Ready to Get Started?',
                'subtitle' => 'Join thousands of satisfied customers',
                'data' => [
                    'button_text' => 'Sign Up Now',
                    'button_link' => '/signup',
                    'secondary_button_text' => 'Learn More',
                    'secondary_button_link' => '/about',
                ],
                'settings' => [
                    'background_color' => '#007bff',
                    'text_color' => '#ffffff',
                ],
                'order' => 3,
                'is_active' => true,
            ],
        ]);

        // Create About Page
        $aboutPage = Page::create([
            'name' => 'About Us',
            'slug' => 'about',
            'description' => 'Learn more about our company and mission',
            'content' => 'We are a leading technology company...',
            'template' => 'default',
            'status' => 'published',
            'is_homepage' => false,
            'order' => 1,
            'published_at' => Carbon::now(),
        ]);

        $aboutPage->sections()->createMany([
            [
                'section_type' => 'text',
                'title' => 'Our Story',
                'content' => 'Founded in 2020, we have been revolutionizing the industry with innovative solutions...',
                'data' => [
                    'layout' => 'two-column',
                ],
                'settings' => [
                    'padding' => 'large',
                ],
                'order' => 1,
                'is_active' => true,
            ],
            [
                'section_type' => 'team',
                'title' => 'Meet Our Team',
                'data' => [
                    'members' => [
                        [
                            'title' => 'John Doe',
                            'position' => 'CEO',
                            'image' => '/images/team/john.jpg',
                            'bio' => 'Visionary leader with 15 years of experience',
                        ],
                        [
                            'title' => 'Jane Smith',
                            'position' => 'CTO',
                            'image' => '/images/team/jane.jpg',
                            'bio' => 'Technology expert and innovator',
                        ],
                    ],
                ],
                'settings' => [
                    'layout' => 'grid',
                    'columns' => 2,
                ],
                'order' => 2,
                'is_active' => true,
            ],
        ]);

        // Create Services Page
        $servicesPage = Page::create([
            'name' => 'Our Services',
            'slug' => 'services',
            'description' => 'Explore our comprehensive range of services',
            'template' => 'default',
            'status' => 'published',
            'order' => 2,
            'published_at' => Carbon::now(),
        ]);

        $servicesPage->sections()->createMany([
            [
                'section_type' => 'services_grid',
                'title'        => 'What We Offer',
                'data'         => [
                    'services' => [
                        [
                            'title'       => 'Web Development',
                            'description' => 'Custom web applications built with modern technologies',
                            'icon'        => 'code',
                            'price'       => 'Starting at $5,000',
                        ],
                        [
                            'title'       => 'Mobile Apps',
                            'description' => 'Native and cross-platform mobile solutions',
                            'icon'        => 'smartphone',
                            'price'       => 'Starting at $8,000',
                        ],
                        [
                            'title'       => 'Cloud Solutions',
                            'description' => 'Scalable cloud infrastructure and deployment',
                            'icon'        => 'cloud',
                            'price'       => 'Custom pricing',
                        ],
                    ],
                ],
                'settings' => [
                    'columns' => 3,
                    'show_prices' => true,
                ],
                'order' => 1,
                'is_active' => true,
            ],
        ]);

        // Create child page under services
        $webDevService = Page::create([
            'name' => 'Web Development',
            'slug' => 'web-development',
            'description' => 'Professional web development services',
            'content' => 'Detailed information about web development services...',
            'parent_id' => $servicesPage->id,
            'template' => 'service-detail',
            'order' => 1,
            'published_at' => Carbon::now(),
        ]);

        // Create Contact Page
        $contactPage = Page::create([
            'name' => 'Contact Us',
            'slug' => 'contact',
            'description' => 'Get in touch with our team',
            'template' => 'contact',
            'status' => 'published',
            'order' => 3,
            'published_at' => Carbon::now(),
        ]);

        $contactPage->sections()->create([
            'section_type' => 'contact_form',
            'title' => 'Send Us a Message',
            'data' => [
                'fields' => [
                    ['title' => 'name', 'type' => 'text', 'required' => true],
                    ['name' => 'email', 'type' => 'email', 'required' => true],
                    ['name' => 'subject', 'type' => 'text', 'required' => false],
                    ['name' => 'message', 'type' => 'textarea', 'required' => true],
                ],
                'contact_info' => [
                    'email' => 'info@example.com',
                    'phone' => '+1 234 567 8900',
                    'address' => '123 Business St, City, Country',
                ],
            ],
            'order' => 1,
            'is_active' => true,
        ]);

        // Add some meta data examples
        // $homepage->setMeta('google_analytics', 'UA-XXXXXXXXX-X');
        // $homepage->setMeta('facebook_pixel', '1234567890');
        // $aboutPage->setMeta('custom_js', '<script>console.log("About page loaded");</script>');

        echo "Pages seeded successfully!\n";
    }
}
