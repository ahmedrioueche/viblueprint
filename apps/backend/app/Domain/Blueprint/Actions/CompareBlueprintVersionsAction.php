<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Actions;

use App\Domain\Blueprint\Exceptions\InvalidBlueprintComparisonException;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Services\BlueprintComparisonService;
use App\Domain\Project\Models\Project;

/**
 * Compares two blueprint versions within the same project.
 */
final class CompareBlueprintVersionsAction
{
    public function __construct(
        private readonly BlueprintComparisonService $comparisonService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(Project $project, Blueprint $from, Blueprint $to): array
    {
        if ($from->project_id !== $project->id || $to->project_id !== $project->id) {
            throw new InvalidBlueprintComparisonException(__('errors.blueprint_comparison_invalid'));
        }

        if ($from->id === $to->id) {
            throw new InvalidBlueprintComparisonException(__('errors.blueprint_comparison_same_version'));
        }

        return $this->comparisonService->compare($from, $to);
    }
}
