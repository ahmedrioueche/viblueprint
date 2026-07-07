<?php

declare(strict_types=1);

namespace App\Domain\Dashboard\Actions;

use App\Domain\Blueprint\Actions\GetProjectHealthAction;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Throwable;

final class GetDashboardSummaryAction
{
    public function __construct(
        private readonly GetProjectHealthAction $getProjectHealth,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(User $user): array
    {
        $projects = Project::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->latest()
            ->limit(6)
            ->get();

        $projectHealth = [];

        foreach ($projects as $project) {
            try {
                $health = ($this->getProjectHealth)($user, $project);
                $projectHealth[] = [
                    'projectId' => $project->id,
                    'projectName' => $project->name,
                    'score' => $health['score'],
                    'grade' => $health['grade'],
                    'issueCount' => count($health['issues']),
                ];
            } catch (Throwable) {
                continue;
            }
        }

        return [
            'status' => 'ok',
            'userId' => $user->id,
            'projectHealth' => $projectHealth,
        ];
    }
}
