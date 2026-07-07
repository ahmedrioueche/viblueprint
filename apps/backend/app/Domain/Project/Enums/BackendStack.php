<?php

declare(strict_types=1);

namespace App\Domain\Project\Enums;

enum BackendStack: string
{
    case Node = 'node';
    case Express = 'express';
    case Nestjs = 'nestjs';
    case Laravel = 'laravel';
    case Django = 'django';
    case Fastapi = 'fastapi';
    case Flask = 'flask';
    case Rails = 'rails';
    case SpringBoot = 'spring_boot';
    case Go = 'go';
    case DotNet = 'dotnet';
    case Phoenix = 'phoenix';
}
