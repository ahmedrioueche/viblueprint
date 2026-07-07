<?php

declare(strict_types=1);

namespace App\Domain\Template\Actions;

use App\Domain\Blueprint\Actions\RequestBlueprintGenerationAction;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Onboarding\Services\OnboardingProgressCalculator;
use App\Domain\Project\Actions\CreateProjectAction;
use App\Domain\Project\DataTransferObjects\ProjectData;
use App\Domain\Project\Enums\BackendStack;
use App\Domain\Project\Enums\DatabaseStack;
use App\Domain\Project\Enums\FrontendStack;
use App\Domain\Project\Models\Project;
use App\Models\User;
use App\Support\StackFeatureNormalizer;

/**
 * Creates an active project from a catalog template and queues blueprint generation.
 */
final class CreateProjectFromTemplateAction
{
    public function __construct(
        private readonly ResolveTemplateAction $resolveTemplate,
        private readonly CreateProjectAction $createProject,
        private readonly RequestBlueprintGenerationAction $requestBlueprintGeneration,
        private readonly OnboardingProgressCalculator $onboardingProgress,
    ) {}

    /**
     * @param  array<string, mixed>  $overrides
     * @return array{project: Project, blueprint: Blueprint}
     */
    public function __invoke(User $user, string $templateSlug, array $overrides = []): array
    {
        $draft = $this->onboardingProgress->draftForUser($user);
        $draft?->delete();

        $template = ($this->resolveTemplate)($templateSlug);
        $config = $template['config'];
        $labels = $template['labels'];

        $name = trim((string) ($overrides['name'] ?? ''));
        if ($name === '') {
            $name = ($labels['name'] ?? $templateSlug).' Project';
        }

        $description = trim((string) ($overrides['description'] ?? ''));
        if ($description === '') {
            $description = (string) ($labels['description'] ?? 'Architecture blueprint project.');
        }

        $projectData = new ProjectData(
            name: $name,
            description: $description,
            frontendStack: FrontendStack::from((string) ($overrides['frontend_stack'] ?? $config['frontend_stack'])),
            backendStack: BackendStack::from((string) ($overrides['backend_stack'] ?? $config['backend_stack'])),
            databaseStack: DatabaseStack::from((string) ($overrides['database_stack'] ?? $config['database_stack'])),
            optionalFeatures: StackFeatureNormalizer::normalize(
                $overrides['optional_features'] ?? $config['optional_features'] ?? [],
            ),
            templateSlug: $templateSlug,
        );

        $project = ($this->createProject)($user, $projectData);
        $blueprint = ($this->requestBlueprintGeneration)($user, $project);

        return [
            'project' => $project->fresh(),
            'blueprint' => $blueprint,
        ];
    }
}
