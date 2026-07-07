<?php

return [

    'default' => 'free',

    'catalog' => [
        'free' => [
            'label' => 'Free',
            'max_projects' => 2,
            'export_formats' => ['markdown'],
            'templates' => true,
            'health_score' => true,
            'github_sync' => false,
            'share_links' => false,
            'architecture_review' => false,
            'price_monthly_cents' => 0,
        ],
        'pro' => [
            'label' => 'Pro',
            'max_projects' => null,
            'export_formats' => ['markdown', 'json', 'zip'],
            'templates' => true,
            'health_score' => true,
            'github_sync' => true,
            'share_links' => true,
            'architecture_review' => true,
            'price_monthly_cents' => 1900,
        ],
        'team' => [
            'label' => 'Team',
            'max_projects' => null,
            'export_formats' => ['markdown', 'json', 'zip'],
            'templates' => true,
            'health_score' => true,
            'github_sync' => true,
            'share_links' => true,
            'architecture_review' => true,
            'price_monthly_cents' => 4900,
        ],
    ],

    'stripe' => [
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'price_ids' => [
            'pro' => env('STRIPE_PRICE_PRO'),
            'team' => env('STRIPE_PRICE_TEAM'),
        ],
        'success_url' => env('STRIPE_SUCCESS_URL', env('APP_FRONTEND_URL', 'http://localhost:5173').'/settings/billing?success=1'),
        'cancel_url' => env('STRIPE_CANCEL_URL', env('APP_FRONTEND_URL', 'http://localhost:5173').'/settings/billing?cancelled=1'),
    ],

];
