<?php

return [

    'frontend' => [
        'react',
        'vue',
        'angular',
        'svelte',
        'nextjs',
        'nuxt',
        'remix',
        'solid',
        'astro',
        'qwik',
    ],

    'backend' => [
        'node',
        'express',
        'nestjs',
        'laravel',
        'django',
        'fastapi',
        'flask',
        'rails',
        'spring_boot',
        'go',
        'dotnet',
        'phoenix',
    ],

    'database' => [
        'postgresql',
        'mysql',
        'mariadb',
        'sqlite',
        'mongodb',
        'redis',
        'supabase',
        'firebase',
        'dynamodb',
        'cockroachdb',
        'planetscale',
    ],

    'optional_features' => [
        'authentication',
        'payments',
        'file_uploads',
        'notifications',
        'search',
        'realtime',
        'i18n',
        'admin_panel',
    ],

    'base_systems' => [
        [
            'slug' => 'project-structure',
            'name' => 'Project Structure',
            'category' => 'frontend',
            'what' => 'The folder layout and module boundaries of the frontend application.',
            'why' => 'A clear structure keeps features maintainable as the app grows.',
            'when' => 'Set up at the start of implementation before feature work.',
            'connections' => 'Supports components, routing, state, and API layers.',
            'implementation' => 'Scaffold a {frontend} app with feature-based folders, shared UI, and typed API clients.',
            'dependsOn' => [],
        ],
        [
            'slug' => 'authentication',
            'name' => 'Authentication',
            'category' => 'backend',
            'what' => 'Verifies user identity and issues sessions or tokens.',
            'why' => 'Required when the app has accounts or protected resources.',
            'when' => 'Implement early if optional feature authentication is enabled.',
            'connections' => 'Used by authorization, API routes, and frontend auth flows.',
            'implementation' => 'Use {backend} auth (Sanctum/JWT/Passport equivalent) with {database} user storage.',
            'dependsOn' => ['api-layer'],
        ],
        [
            'slug' => 'api-layer',
            'name' => 'API Layer',
            'category' => 'frontend',
            'what' => 'Typed client functions that call the backend API.',
            'why' => 'Centralizes HTTP logic away from UI components.',
            'when' => 'Before building data-driven screens.',
            'connections' => 'Connects UI/state to backend controllers.',
            'implementation' => 'Create a {frontend} service layer with typed DTOs matching backend resources.',
            'dependsOn' => [],
        ],
    ],

];
