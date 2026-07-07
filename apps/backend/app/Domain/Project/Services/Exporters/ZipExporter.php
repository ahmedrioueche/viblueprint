<?php

declare(strict_types=1);

namespace App\Domain\Project\Services\Exporters;

use App\Domain\Project\DataTransferObjects\ProjectExportData;
use Illuminate\Support\Str;
use RuntimeException;
use ZipArchive;

final class ZipExporter
{
    public function __construct(
        private readonly MarkdownExporter $markdownExporter,
        private readonly JsonExporter $jsonExporter,
        private readonly AgentsMdExporter $agentsMdExporter,
    ) {}

    public function export(ProjectExportData $data): string
    {
        $tempPath = tempnam(sys_get_temp_dir(), 'viblueprint-export-');

        if ($tempPath === false) {
            throw new RuntimeException('Unable to create temporary export file.');
        }

        $zipPath = $tempPath.'.zip';
        @unlink($tempPath);

        $zip = new ZipArchive;

        if ($zip->open($zipPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Unable to create ZIP archive.');
        }

        $zip->addFromString('README.md', $this->markdownExporter->export($data));
        $zip->addFromString('AGENTS.md', $this->agentsMdExporter->exportAgentsMd($data));
        $zip->addFromString('.cursor/rules/viblueprint.mdc', $this->agentsMdExporter->exportCursorRules($data));
        $zip->addFromString('viblueprint.json', $this->jsonExporter->export($data));

        foreach ($data->orderedSystems as $system) {
            $zip->addFromString(
                'systems/'.$system->slug.'.md',
                $this->markdownExporter->exportSystem($system, $data),
            );

            $prompt = $this->markdownExporter->exportPrompt($system, $data);

            if ($prompt !== null) {
                $zip->addFromString('prompts/'.$system->slug.'.md', $prompt);
            }
        }

        $zip->close();

        $contents = file_get_contents($zipPath);

        @unlink($zipPath);

        if ($contents === false) {
            throw new RuntimeException('Unable to read ZIP archive.');
        }

        return $contents;
    }

    public function filename(ProjectExportData $data): string
    {
        return Str::slug($data->project->name).'-v'.$data->blueprint->version.'.zip';
    }
}
