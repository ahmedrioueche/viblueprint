<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Actions;

use App\Domain\Blueprint\Models\System;
use App\Domain\Blueprint\Queries\ResolveLatestCompletedBlueprintQuery;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Persists manually adjusted graph node positions for a project's latest blueprint.
 */
final class UpdateGraphPositionsAction
{
    public function __construct(
        private readonly ResolveLatestCompletedBlueprintQuery $resolveLatestCompletedBlueprint,
    ) {}

    /**
     * @param  list<array{systemId: int, x: float, y: float}>  $positions
     */
    public function __invoke(User $user, Project $project, array $positions): void
    {
        $blueprint = ($this->resolveLatestCompletedBlueprint)($project);
        $validSystemIds = $blueprint->systems()->pluck('id')->all();

        foreach ($positions as $position) {
            if (! in_array($position['systemId'], $validSystemIds, true)) {
                throw ValidationException::withMessages([
                    'positions' => [__('errors.graph_position_invalid')],
                ]);
            }
        }

        DB::transaction(function () use ($positions): void {
            foreach ($positions as $position) {
                System::query()
                    ->whereKey($position['systemId'])
                    ->update([
                        'position_x' => $position['x'],
                        'position_y' => $position['y'],
                    ]);
            }
        });
    }
}
