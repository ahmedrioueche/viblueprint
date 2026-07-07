<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Actions;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Project\Models\Project;
use Illuminate\Support\Facades\DB;

final class SetBlueprintReferenceAction
{
    public function __invoke(Project $project, Blueprint $blueprint): Blueprint
    {
        DB::transaction(function () use ($project, $blueprint): void {
            Blueprint::query()
                ->where('project_id', $project->id)
                ->update(['is_reference' => false]);

            $blueprint->update(['is_reference' => true]);
        });

        return $blueprint->fresh();
    }
}
