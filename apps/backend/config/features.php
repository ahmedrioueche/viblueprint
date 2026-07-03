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

];
