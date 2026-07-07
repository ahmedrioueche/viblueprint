<?php

declare(strict_types=1);

namespace App\Domain\Prompt\Services;

use App\Domain\Blueprint\Models\System;
use App\Domain\Prompt\Enums\ImplementationPath;
use App\Domain\Prompt\Models\GeneratedPrompt;
use App\Models\User;
use App\Support\Ai\AiClientInterface;

/**
 * Generates a single-system implementation prompt using project context.
 */
final class PromptGeneratorService
{
    public function __construct(
        private readonly AiClientInterface $aiClient,
    ) {}

    public function generate(User $user, System $system, ImplementationPath $path = ImplementationPath::Mvp): GeneratedPrompt
    {
        $system->loadMissing([
            'blueprint.project',
            'outgoingDependencies.targetSystem',
            'incomingDependencies.sourceSystem',
        ]);

        $project = $system->blueprint->project;

        $relatedSystems = $system->outgoingDependencies
            ->merge($system->incomingDependencies)
            ->map(fn ($dependency) => $dependency->sourceSystem?->name ?? $dependency->targetSystem?->name)
            ->filter()
            ->unique()
            ->values()
            ->all();

        $prompt = $this->buildPrompt($system, $project, $relatedSystems, $path);
        $content = $this->aiClient->chat([
            ['role' => 'user', 'content' => $prompt],
        ], ['temperature' => 0.5]);

        return GeneratedPrompt::query()->create([
            'system_id' => $system->id,
            'user_id' => $user->id,
            'content' => trim($content),
            'implementation_path' => $path->value,
            'stack_context' => [
                'frontendStack' => $project->frontend_stack->value,
                'backendStack' => $project->backend_stack->value,
                'databaseStack' => $project->database_stack->value,
                'optionalFeatures' => $project->optional_features ?? [],
            ],
            'created_at' => now(),
        ]);
    }

    /**
     * @param  list<string>  $relatedSystems
     */
    private function buildPrompt(
        System $system,
        \App\Domain\Project\Models\Project $project,
        array $relatedSystems,
        ImplementationPath $path,
    ): string {
        $related = $relatedSystems === [] ? 'None' : implode(', ', $relatedSystems);
        $pathGuidance = match ($path) {
            ImplementationPath::Mvp => 'Target a minimal MVP slice: smallest working implementation, defer nice-to-haves, keep scope tight.',
            ImplementationPath::Production => 'Target production readiness: tests, error handling, observability, security hardening, and operational concerns.',
        };

        return <<<PROMPT
Generate a focused implementation prompt for an AI coding assistant (Cursor, Claude Code, or ChatGPT).

Implementation path: {$path->value}
{$pathGuidance}

Project: {$project->name}
Description: {$project->description}
Stacks: frontend={$project->frontend_stack->value}, backend={$project->backend_stack->value}, database={$project->database_stack->value}

System to implement: {$system->name} ({$system->slug})
Category: {$system->category->value}

What: {$system->what}
Why: {$system->why}
When: {$system->when}
Connections: {$system->connections}
Recommended approach: {$system->implementation}
Related systems: {$related}

Write ONE implementation prompt that:
- focuses only on this system
- references the selected stacks explicitly
- lists concrete files/modules to create
- includes acceptance criteria
- does not implement unrelated systems
PROMPT;
    }
}
