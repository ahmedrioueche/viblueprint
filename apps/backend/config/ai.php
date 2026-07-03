<?php

return [

    /*
    |--------------------------------------------------------------------------
    | AI Provider
    |--------------------------------------------------------------------------
    |
    | Supported: gemini
    |
    */

    'provider' => env('AI_PROVIDER', 'gemini'),

    'api_key' => env('AI_API_KEY'),

    'model' => env('AI_MODEL', 'gemini-2.0-flash'),

    'timeout' => (int) env('AI_TIMEOUT', 120),

    'providers' => [

        'gemini' => [
            'base_url' => env('AI_GEMINI_BASE_URL', 'https://generativelanguage.googleapis.com/v1beta'),
            'max_retries' => 3,
            'retry_delay_ms' => 500,
        ],

    ],

];
