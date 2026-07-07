<?php

declare(strict_types=1);

namespace App\Domain\Project\Services\Exporters;

use App\Domain\Project\DataTransferObjects\ProjectExportData;
use Illuminate\Support\Str;

final class JsonExporter
{
    public function export(ProjectExportData $data): string
    {
        $payload = [
            'schemaVersion' => '1.0',
            'exportedAt' => now()->toIso8601String(),
            'project' => [
                'id' => $data->project->id,
                'name' => $data->project->name,
                'description' => $data->project->description,
                'frontendStack' => $data->project->frontend_stack?->value,
                'backendStack' => $data->project->backend_stack?->value,
                'databaseStack' => $data->project->database_stack?->value,
                'optionalFeatures' => $data->project->optional_features ?? [],
            ],
            'blueprint' => [
                'id' => $data->blueprint->id,
                'version' => $data->blueprint->version,
                'generatedAt' => $data->blueprint->generated_at?->toIso8601String(),
            ],
            'systems' => $data->orderedSystems->map(fn ($system): array => [
                'id' => $system->id,
                'slug' => $system->slug,
                'name' => $system->name,
                'category' => $system->category->value,
                'what' => $system->what,
                'why' => $system->why,
                'when' => $system->when,
                'connections' => $system->connections,
                'implementation' => $system->implementation,
                'sortOrder' => $system->sort_order,
                'prompt' => $data->promptsBySystemId[$system->id] ?? null,
            ])->values()->all(),
            'dependencies' => $data->dependencies,
        ];

        return json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }

    public function filename(ProjectExportData $data): string
    {
        return Str::slug($data->project->name).'-v'.$data->blueprint->version.'.json';
    }
}
