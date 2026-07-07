<?php

declare(strict_types=1);

namespace App\Domain\Project\Enums;

enum FrontendStack: string
{
    case React = 'react';
    case Vue = 'vue';
    case Angular = 'angular';
    case Svelte = 'svelte';
    case Nextjs = 'nextjs';
    case Nuxt = 'nuxt';
    case Remix = 'remix';
    case Solid = 'solid';
    case Astro = 'astro';
    case Qwik = 'qwik';
}
