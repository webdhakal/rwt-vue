<?php

use Illuminate\Support\Str;

if (! function_exists('mailPreviewData')) {
    function mailPreviewData(string $view): array
    {
        return match (Str::afterLast($view, '.')) {

            'register-admin' => [
                'user' => (object) [
                    'id'         => 1,
                    'fullname'   => 'Pramesh Dhakal',
                    'email'      => 'abc@gmail.com',
                    'created_at' => now()->format('M d, Y'),
                ],
                'roles' => 'admin',
            ],

            'register-user' => [
                'user' => (object) [
                    'name'   => 'Pramesh Dhakal',
                ],
                'loginUrl' => 'admin',
            ],

            'otp' => [
                'user' => (object) [
                    'fullname' => 'Pramesh Dhakal',
                ],
                'otp' => '123456',
            ],

            'invite' => [
                'team' => 'Laravel Devs',
                'invitedBy' => 'Admin',
            ],

            default => [],
        };
    }
}
