<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Services;

use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Blueprint\Events\BlueprintGenerated;
use App\Domain\Blueprint\Exceptions\BlueprintGenerationException;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Actions\PersistBlueprintSystemsAction;
use App\Support\Ai\AiBlueprintResponseParser;
use App\Support\Ai\AiClientInterface;
use Illuminate\Support\Facades\Log;

/**
 * Orchestrates AI blueprint generation for a project blueprint record.
 */
final class BlueprintGeneratorService
{
    public function __construct(
        private readonly AiClientInterface $aiClient,
        private readonly AiBlueprintResponseParser $parser,
        private readonly PersistBlueprintSystemsAction $persistSystems,
    ) {}

    public function generate(Blueprint $blueprint): Blueprint
    {
        $blueprint->update([
            'status' => BlueprintStatus::Processing,
            'status_message' => null,
        ]);

        try {
            $project = $blueprint->project;
            $prompt = $this->buildPrompt($project);
            $rawResponse = $this->aiClient->chat([
                ['role' => 'user', 'content' => $prompt],
            ], ['temperature' => 0.4]);

            $parsed = $this->parser->parse($rawResponse);
            $systems = $this->mergeWithBaseTemplates($parsed['systems'], $project);

            ($this->persistSystems)($blueprint, $systems);

            $blueprint->update([
                'status' => BlueprintStatus::Completed,
                'generated_at' => now(),
                'status_message' => null,
            ]);

            event(new BlueprintGenerated($blueprint->fresh()));

            return $blueprint->fresh(['systems', 'dependencies']);
        } catch (BlueprintGenerationException $exception) {
            $this->markFailed($blueprint, $exception->getMessage());
            throw $exception;
        } catch (\Throwable $exception) {
            $this->markFailed($blueprint, __('errors.blueprint_generation_failed'));
            throw new BlueprintGenerationException(__('errors.blueprint_generation_failed'), previous: $exception);
        }
    }

    private function markFailed(Blueprint $blueprint, string $message): void
    {
        $blueprint->update([
            'status' => BlueprintStatus::Failed,
            'status_message' => $message,
        ]);

        Log::error('blueprint.generation_failed', [
            'blueprint_id' => $blueprint->id,
            'project_id' => $blueprint->project_id,
            'message' => $message,
        ]);
    }

    private function buildPrompt(\App\Domain\Project\Models\Project $project): string
    {
        $optionalFeatures = implode(', ', $project->optional_features ?? []);

        return <<<PROMPT
You are ViBlueprint, an application architect. Generate a structured architecture blueprint as strict JSON only.

Project: {$project->name}
Description: {$project->description}
Frontend stack: {$project->frontend_stack->value}
Backend stack: {$project->backend_stack->value}
Database stack: {$project->database_stack->value}
Optional features: {$optionalFeatures}

Return JSON with this exact shape:
{
  "systems": [
    {
      "slug": "kebab-case-identifier",
      "name": "Human Name",
      "category": "frontend|backend|database|infrastructure",
      "what": "concise explanation",
      "why": "why it is needed",
      "when": "when to implement it",
      "connections": "how it connects to other systems",
      "implementation": "recommended implementation for the selected stacks",
      "dependsOn": ["other-system-slug"]
    }
  ]
}

Include at least 8 systems tailored to this application. Use practical, concise learning content.
PROMPT;
    }

    /**
     * @param  list<array<string, mixed>>  $aiSystems
     * @return list<array<string, mixed>>
     */
    private function mergeWithBaseTemplates(array $aiSystems, \App\Domain\Project\Models\Project $project): array
    {
        $baseSystems = config('stacks.base_systems', []);
        $aiSlugs = array_column($aiSystems, 'slug');

        foreach ($baseSystems as $baseSystem) {
            if (! in_array($baseSystem['slug'], $aiSlugs, true)) {
                $aiSystems[] = array_merge($baseSystem, [
                    'implementation' => str_replace(
                        ['{frontend}', '{backend}', '{database}'],
                        [$project->frontend_stack->value, $project->backend_stack->value, $project->database_stack->value],
                        (string) $baseSystem['implementation'],
                    ),
                ]);
            }
        }

        return $aiSystems;
    }
}
