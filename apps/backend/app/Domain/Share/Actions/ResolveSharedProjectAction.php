<?php

declare(strict_types=1);

namespace App\Domain\Share\Actions;

use App\Domain\Blueprint\Queries\ResolveLatestCompletedBlueprintQuery;
use App\Domain\Blueprint\Services\GraphViewBuilder;
use App\Domain\Share\Exceptions\ShareLinkInvalidException;
use App\Domain\Share\Models\ProjectShareLink;

final class ResolveSharedProjectAction
{
    public function __construct(
        private readonly ResolveLatestCompletedBlueprintQuery $resolveLatestCompletedBlueprint,
        private readonly GraphViewBuilder $graphViewBuilder,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function __invoke(string $token): array
    {
        /** @var ProjectShareLink|null $shareLink */
        $shareLink = ProjectShareLink::query()
            ->with('project')
            ->where('token', $token)
            ->first();

        if ($shareLink === null || ! $shareLink->isActive()) {
            throw new ShareLinkInvalidException(__('errors.share_link_invalid'));
        }

        $project = $shareLink->project;
        $blueprint = ($this->resolveLatestCompletedBlueprint)($project);
        $graph = $this->graphViewBuilder->build($blueprint, $shareLink->created_by, null, null);

        return [
            'project' => [
                'name' => $project->name,
                'description' => $project->description,
            ],
            'graph' => $graph,
            'readOnly' => true,
        ];
    }
}
