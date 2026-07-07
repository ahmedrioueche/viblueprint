<?php

declare(strict_types=1);

namespace App\Domain\Project\Services\Exporters;

use App\Domain\Blueprint\Models\System;
use App\Domain\Project\DataTransferObjects\ProjectExportData;
use Illuminate\Support\Str;

final class MarkdownExporter
{
    public function export(ProjectExportData $data): string
    {
        $project = $data->project;
        $lines = [
            '# '.$project->name,
            '',
            $project->description,
            '',
            '## Tech stack',
            '',
            '- Frontend: '.($project->frontend_stack?->value ?? 'n/a'),
            '- Backend: '.($project->backend_stack?->value ?? 'n/a'),
            '- Database: '.($project->database_stack?->value ?? 'n/a'),
            '',
            '## Optional features',
            '',
        ];

        if ($project->optional_features === []) {
            $lines[] = '_None selected._';
        } else {
            foreach ($project->optional_features as $feature) {
                $lines[] = '- '.$feature;
            }
        }

        $lines[] = '';
        $lines[] = '## Blueprint';
        $lines[] = '';
        $lines[] = '- Version: '.$data->blueprint->version;
        $lines[] = '- Generated: '.($data->blueprint->generated_at?->toIso8601String() ?? 'n/a');
        $lines[] = '';
        $lines[] = '## Systems (build order)';
        $lines[] = '';

        foreach ($data->orderedSystems->values() as $index => $system) {
            $lines = array_merge($lines, $this->renderSystemSection($system, $index + 1, $data));
            $lines[] = '';
        }

        $lines[] = '---';
        $lines[] = '';
        $lines[] = '_Exported from ViBlueprint._';

        return implode("\n", $lines);
    }

    /**
     * @return list<string>
     */
    private function renderSystemSection(System $system, int $position, ProjectExportData $data): array
    {
        $prompt = $data->promptsBySystemId[$system->id] ?? null;

        return [
            '### '.$position.'. '.$system->name,
            '',
            '- Slug: `'.$system->slug.'`',
            '- Category: '.$system->category->value,
            '',
            '#### What',
            '',
            $system->what,
            '',
            '#### Why',
            '',
            $system->why,
            '',
            '#### When',
            '',
            $system->when,
            '',
            '#### Connections',
            '',
            $system->connections,
            '',
            '#### Implementation',
            '',
            $system->implementation,
            '',
            '#### Prompt',
            '',
            $prompt ?? '_No prompt generated yet._',
        ];
    }

    public function exportSystem(System $system, ProjectExportData $data): string
    {
        $prompt = $data->promptsBySystemId[$system->id] ?? null;

        return implode("\n", [
            '# '.$system->name,
            '',
            '- Category: '.$system->category->value,
            '',
            '## What',
            '',
            $system->what,
            '',
            '## Why',
            '',
            $system->why,
            '',
            '## When',
            '',
            $system->when,
            '',
            '## Connections',
            '',
            $system->connections,
            '',
            '## Implementation',
            '',
            $system->implementation,
            '',
            '## Prompt',
            '',
            $prompt ?? '_No prompt generated yet._',
        ]);
    }

    public function exportPrompt(System $system, ProjectExportData $data): ?string
    {
        $prompt = $data->promptsBySystemId[$system->id] ?? null;

        if ($prompt === null) {
            return null;
        }

        return implode("\n", [
            '# Prompt: '.$system->name,
            '',
            $prompt,
        ]);
    }

    public function filename(ProjectExportData $data, string $extension): string
    {
        return Str::slug($data->project->name).'-v'.$data->blueprint->version.'.'.$extension;
    }
}
