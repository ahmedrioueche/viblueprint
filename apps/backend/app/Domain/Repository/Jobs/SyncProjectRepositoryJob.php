<?php

declare(strict_types=1);

namespace App\Domain\Repository\Jobs;

use App\Domain\Repository\Actions\SyncProjectRepositoryAction;
use App\Domain\Repository\Models\ProjectRepository;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Throwable;

final class SyncProjectRepositoryJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 2;

    public int $backoff = 15;

    public function __construct(public readonly int $projectRepositoryId) {}

    public function handle(SyncProjectRepositoryAction $syncProjectRepository): void
    {
        $repository = ProjectRepository::query()->findOrFail($this->projectRepositoryId);
        $syncProjectRepository($repository);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('repository.job_failed', [
            'project_repository_id' => $this->projectRepositoryId,
            'message' => $exception?->getMessage(),
        ]);
    }
}
