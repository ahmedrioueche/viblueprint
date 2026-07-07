<?php

return [

    'catalog' => [
        'saas-auth-billing' => [
            'featured' => true,
            'curator' => 'ViBlueprint',
            'category' => 'saas',
            'frontend_stack' => 'vue',
            'backend_stack' => 'laravel',
            'database_stack' => 'postgresql',
            'optional_features' => ['authentication', 'payments', 'notifications', 'admin_panel'],
            'suggested_systems' => ['Authentication', 'API Layer', 'PostgreSQL Database', 'Stripe Billing', 'Admin Panel'],
            'icon' => 'payments',
        ],
        'internal-admin-tool' => [
            'featured' => true,
            'curator' => 'ViBlueprint',
            'category' => 'internal',
            'frontend_stack' => 'vue',
            'backend_stack' => 'laravel',
            'database_stack' => 'postgresql',
            'optional_features' => ['authentication', 'admin_panel', 'file_uploads'],
            'suggested_systems' => ['Authentication', 'Role-Based Access', 'CRUD Modules', 'Audit Log', 'Admin Dashboard'],
            'icon' => 'admin_panel_settings',
        ],
        'ai-wrapper-app' => [
            'featured' => true,
            'curator' => 'Community',
            'category' => 'ai',
            'frontend_stack' => 'react',
            'backend_stack' => 'node',
            'database_stack' => 'postgresql',
            'optional_features' => ['authentication', 'payments', 'notifications'],
            'suggested_systems' => ['Authentication', 'API Layer', 'LLM Gateway', 'Usage Metering', 'Chat UI'],
            'icon' => 'smart_toy',
        ],
        'marketplace' => [
            'featured' => false,
            'curator' => 'Community',
            'category' => 'marketplace',
            'frontend_stack' => 'react',
            'backend_stack' => 'nestjs',
            'database_stack' => 'postgresql',
            'optional_features' => ['authentication', 'payments', 'search', 'file_uploads'],
            'suggested_systems' => ['User Accounts', 'Listings API', 'Payments', 'Search Index', 'Seller Dashboard'],
            'icon' => 'storefront',
        ],
    ],

];
