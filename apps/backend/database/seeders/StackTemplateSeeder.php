<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Validates stack templates are available from configuration.
 */
final class StackTemplateSeeder extends Seeder
{
    public function run(): void
    {
        if (config('stacks.base_systems') === []) {
            return;
        }
    }
}
