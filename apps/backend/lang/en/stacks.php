<?php

declare(strict_types=1);

return [
    'frontend' => [
        'react' => [
            'label' => 'React',
        ],
        'vue' => [
            'label' => 'Vue',
        ],
    ],
    'backend' => [
        'node' => [
            'label' => 'Node.js',
        ],
        'nestjs' => [
            'label' => 'NestJS',
        ],
        'laravel' => [
            'label' => 'Laravel',
        ],
    ],
    'database' => [
        'postgresql' => [
            'label' => 'PostgreSQL',
        ],
        'mysql' => [
            'label' => 'MySQL',
        ],
    ],
    'optional_features' => [
        'authentication' => [
            'label' => 'Authentication',
            'description' => 'User accounts, login, and session or token management.',
        ],
        'payments' => [
            'label' => 'Payments',
            'description' => 'Checkout flows and payment provider integration.',
        ],
        'file_uploads' => [
            'label' => 'File Uploads',
            'description' => 'Upload, store, and serve user files.',
        ],
        'notifications' => [
            'label' => 'Notifications',
            'description' => 'Email, push, or in-app notification delivery.',
        ],
        'search' => [
            'label' => 'Search',
            'description' => 'Full-text or faceted search across application data.',
        ],
        'realtime' => [
            'label' => 'Realtime',
            'description' => 'Live updates via WebSockets or similar channels.',
        ],
        'i18n' => [
            'label' => 'Internationalization',
            'description' => 'Multi-language UI and locale-aware content.',
        ],
        'admin_panel' => [
            'label' => 'Admin Panel',
            'description' => 'Internal tools for managing users and content.',
        ],
    ],
];
