<?php

declare(strict_types=1);

namespace App\Domain\Project\Services\Exporters;

use App\Domain\Project\DataTransferObjects\ProjectExportData;

final class AgentsMdExporter
{
    public function __construct(
        private readonly MarkdownExporter $markdownExporter,
    ) {}

    public function exportAgentsMd(ProjectExportData $data): string
    {
        $project = $data->project;
        $lines = [
            '# '.$project->name.' — architecture guide',
            '',
            'This project was exported from [ViBlueprint](https://viblueprint.app). Use this file as persistent context for AI-assisted development.',
            '',
            '## Product summary',
            '',
            $project->description,
            '',
            '## Tech stack',
            '',
            '- Frontend: '.($project->frontend_stack?->value ?? 'n/a'),
            '- Backend: '.($project->backend_stack?->value ?? 'n/a'),
            '- Database: '.($project->database_stack?->value ?? 'n/a'),
            '',
            '## Build order',
            '',
            'Implement systems in dependency order. Each system has a dedicated prompt in `prompts/` and detail in `systems/`.',
            '',
        ];

        foreach ($data->orderedSystems->values() as $index => $system) {
            $lines[] = ($index + 1).'. **'.$system->name.'** (`'.$system->slug.'`) — '.$system->category->value;
        }

        $lines[] = '';
        $lines[] = '## Rules for AI assistants';
        $lines[] = '';
        $lines[] = '- Respect the dependency order above; do not implement downstream systems before their dependencies.';
        $lines[] = '- Match the declared stack choices unless the user explicitly changes them.';
        $lines[] = '- Prefer minimal MVP slices first; defer optional systems marked in the blueprint.';
        $lines[] = '- When generating code, cite which system slug you are implementing.';
        $lines[] = '';
        $lines[] = '## Reference files';
        $lines[] = '';
        $lines[] = '- `viblueprint.json` — machine-readable blueprint';
        $lines[] = '- `systems/*.md` — per-system learning notes';
        $lines[] = '- `prompts/*.md` — copy-paste implementation prompts';
        $lines[] = '';
        $lines[] = '_Exported from ViBlueprint blueprint v'.$data->blueprint->version.'._';

        return implode("\n", $lines);
    }

    public function exportCursorRules(ProjectExportData $data): string
    {
        $project = $data->project;

        return implode("\n", [
            '---',
            'description: ViBlueprint architecture context for '.$project->name,
            'globs:',
            'alwaysApply: true',
            '---',
            '',
            '# '.$project->name,
            '',
            $project->description,
            '',
            'Stack: '.($project->frontend_stack?->value ?? '?').' + '.($project->backend_stack?->value ?? '?').' + '.($project->database_stack?->value ?? '?'),
            '',
            'Follow the build order in AGENTS.md and system prompts under prompts/.',
        ]);
    }
}
