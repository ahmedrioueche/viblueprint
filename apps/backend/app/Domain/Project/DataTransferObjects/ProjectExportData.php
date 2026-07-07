<?php

declare(strict_types=1);

namespace App\Domain\Project\DataTransferObjects;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Project\Models\Project;
use Illuminate\Support\Collection;

final class ProjectExportData
{
    /**
     * @param  Collection<int, System>  $orderedSystems
     * @param  list<array<string, mixed>>  $dependencies
     * @param  array<int, string|null>  $promptsBySystemId
     */
    public function __construct(
        public readonly Project $project,
        public readonly Blueprint $blueprint,
        public readonly Collection $orderedSystems,
        public readonly array $dependencies,
        public readonly array $promptsBySystemId,
    ) {}
}
