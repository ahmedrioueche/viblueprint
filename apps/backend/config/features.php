<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Email Enabled
    |--------------------------------------------------------------------------
    |
    | When true, verification emails are sent on registration and protected
    | API routes require a verified email address. When false, no emails are
    | sent and users may access all routes while email_verified_at stays null.
    |
    */

    'email_enabled' => (bool) env('EMAIL_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Demo Users Enabled
    |--------------------------------------------------------------------------
    |
    | When true, php artisan db:seed creates predefined demo accounts for
    | local development. Keep false in staging and production.
    |
    */

    'demo_users_enabled' => (bool) env('DEMO_USERS_ENABLED', false),

];
