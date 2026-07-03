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

    'relationship_types' => [
        'depends_on',
        'communicates_with',
        'extends',
    ],

];
