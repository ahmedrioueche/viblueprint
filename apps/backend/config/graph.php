<?php

return [

    'category_columns' => [
        'frontend' => 80,
        'backend' => 320,
        'database' => 560,
        'infrastructure' => 440,
    ],

    'category_order' => [
        'frontend',
        'backend',
        'database',
        'infrastructure',
    ],

    'row_start_y' => 80,

    'row_height' => 120,

    'default_column_x' => 320,

    'layout' => [
        'node_width' => 220,
        'node_height' => 110,
        'column_gap' => 100,
        'row_gap' => 48,
        'start_x' => 80,
        'start_y' => 80,
    ],

    'relationship_types' => [
        'depends_on',
        'communicates_with',
        'extends',
    ],

];
