<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Demo Accounts
    |--------------------------------------------------------------------------
    |
    | Seeded only when DEMO_USERS_ENABLED=true. Passwords are read from .env
    | so local teams can override defaults without editing code.
    |
    */

    'password' => env('DEMO_USER_PASSWORD', 'password'),

    'users' => [
        [
            'name' => 'Demo User',
            'email' => env('DEMO_USER_EMAIL', 'demo@viblueprint.test'),
            'verified' => true,
        ],
        [
            'name' => 'Unverified Demo',
            'email' => env('DEMO_UNVERIFIED_USER_EMAIL', 'demo-unverified@viblueprint.test'),
            'verified' => false,
        ],
    ],

];
