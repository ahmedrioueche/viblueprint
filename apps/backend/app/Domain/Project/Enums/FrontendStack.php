<?php

declare(strict_types=1);

namespace App\Domain\Project\Enums;

enum FrontendStack: string
{
    case React = 'react';
    case Vue = 'vue';
}
