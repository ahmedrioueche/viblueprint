<?php

declare(strict_types=1);

namespace App\Domain\Project\Actions;

use App\Domain\Billing\Services\PlanService;
use App\Domain\Project\DataTransferObjects\ProjectExportData;
use App\Domain\Project\Models\Project;
use App\Domain\Project\Services\Exporters\JsonExporter;
use App\Domain\Project\Services\Exporters\MarkdownExporter;
use App\Domain\Project\Services\Exporters\ZipExporter;
use App\Domain\Project\Services\ProjectExportDataBuilder;
use App\Models\User;
use Symfony\Component\HttpFoundation\Response;

/**
 * Exports a project blueprint in the requested format.
 */
final class ExportProjectAction
{
    public function __construct(
        private readonly ProjectExportDataBuilder $exportDataBuilder,
        private readonly MarkdownExporter $markdownExporter,
        private readonly JsonExporter $jsonExporter,
        private readonly ZipExporter $zipExporter,
        private readonly PlanService $planService,
    ) {}

    public function __invoke(User $user, Project $project, string $format): Response
    {
        $this->planService->assertCanExport($user, $format);

        $data = $this->exportDataBuilder->build($user, $project);

        return match ($format) {
            'markdown' => $this->markdownResponse($data),
            'json' => $this->jsonResponse($data),
            'zip' => $this->zipResponse($data),
        };
    }

    private function markdownResponse(ProjectExportData $data): Response
    {
        $filename = $this->markdownExporter->filename($data, 'md');

        return response($this->markdownExporter->export($data), 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function jsonResponse(ProjectExportData $data): Response
    {
        $filename = $this->jsonExporter->filename($data);

        return response($this->jsonExporter->export($data), 200, [
            'Content-Type' => 'application/json; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    private function zipResponse(ProjectExportData $data): Response
    {
        $filename = $this->zipExporter->filename($data);

        return response($this->zipExporter->export($data), 200, [
            'Content-Type' => 'application/zip',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }
}
