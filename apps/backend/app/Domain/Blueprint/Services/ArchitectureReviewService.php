<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Services;

use App\Domain\Blueprint\Queries\ResolveLatestCompletedBlueprintQuery;
use App\Domain\Project\Models\Project;
use App\Support\Ai\AiClientInterface;
use Illuminate\Support\Str;

final class ArchitectureReviewService
{
    public function __construct(
        private readonly ResolveLatestCompletedBlueprintQuery $resolveLatestCompletedBlueprint,
        private readonly ArchitectureHealthService $healthService,
        private readonly AiClientInterface $aiClient,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function review(Project $project, int $userId): array
    {
        $blueprint = ($this->resolveLatestCompletedBlueprint)($project);
        $health = $this->healthService->assess($project, $blueprint, $userId);

        $systemsSummary = $blueprint->systems()
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($system): string => '- '.$system->name.' ('.$system->category->value.'): '.$system->what)
            ->implode("\n");

        $issuesSummary = collect($health['issues'])
            ->map(fn (array $issue): string => '- ['.$issue['severity'].'] '.$issue['message'])
            ->implode("\n");

        $prompt = implode("\n", [
            'You are a senior software architect reviewing a ViBlueprint architecture plan.',
            '',
            'Project: '.$project->name,
            'Description: '.$project->description,
            'Stack: '.($project->frontend_stack?->value ?? '?').' / '.($project->backend_stack?->value ?? '?').' / '.($project->database_stack?->value ?? '?'),
            '',
            'Systems:',
            $systemsSummary,
            '',
            'Rule-based health score: '.$health['score'].'/100',
            'Known issues:',
            $issuesSummary !== '' ? $issuesSummary : '- None detected',
            '',
            'Respond with valid JSON only using this schema:',
            '{"summary":"string","strengths":["string"],"risks":["string"],"recommendations":["string"],"suggestedOrder":["string"]}',
        ]);

        $raw = $this->aiClient->chat([
            ['role' => 'user', 'content' => $prompt],
        ], ['temperature' => 0.4]);

        $parsed = $this->parseJsonResponse($raw);

        return [
            'healthScore' => $health['score'],
            'healthGrade' => $health['grade'],
            'summary' => (string) ($parsed['summary'] ?? 'Review completed.'),
            'strengths' => array_values((array) ($parsed['strengths'] ?? [])),
            'risks' => array_values((array) ($parsed['risks'] ?? [])),
            'recommendations' => array_values((array) ($parsed['recommendations'] ?? [])),
            'suggestedOrder' => array_values((array) ($parsed['suggestedOrder'] ?? [])),
            'generatedAt' => now()->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function parseJsonResponse(string $raw): array
    {
        $trimmed = trim($raw);
        $jsonStart = strpos($trimmed, '{');
        $jsonEnd = strrpos($trimmed, '}');

        if ($jsonStart === false || $jsonEnd === false) {
            return ['summary' => Str::limit($trimmed, 500)];
        }

        $json = substr($trimmed, $jsonStart, $jsonEnd - $jsonStart + 1);

        try {
            return json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return ['summary' => Str::limit($trimmed, 500)];
        }
    }
}
