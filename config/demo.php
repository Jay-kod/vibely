<?php

return [
    'enabled' => env('APP_ENV') === 'local',

    'admin' => [
        'name' => 'Demo Admin',
        'email' => 'demo.admin@vibely.test',
        'password' => 'VibelyDemoAdmin!2026',
        'role' => 'super_admin',
    ],

    'user' => [
        'name' => 'Demo User',
        'email' => 'demo.user@vibely.test',
        'password' => 'VibelyDemoUser!2026',
        'role' => 'user',
    ],
];
