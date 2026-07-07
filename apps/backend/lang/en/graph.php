<?php

declare(strict_types=1);

return [
    'categories' => [
        'frontend' => [
            'label' => 'Frontend',
        ],
        'backend' => [
            'label' => 'Backend',
        ],
        'database' => [
            'label' => 'Database',
        ],
        'infrastructure' => [
            'label' => 'Infrastructure',
        ],
    ],
    'relationship_types' => [
        'depends_on' => [
            'label' => 'Depends on',
        ],
        'communicates_with' => [
            'label' => 'Communicates with',
        ],
        'extends' => [
            'label' => 'Extends',
        ],
    ],
    'positions_saved' => 'Graph layout saved.',
];
