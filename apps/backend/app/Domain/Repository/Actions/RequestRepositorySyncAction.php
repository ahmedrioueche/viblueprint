<?php

declare(strict_types=1);

namespace App\Domain\Repository\Actions;

use App\Domain\Project\Models\Project;
use App\Domain\Repository\Jobs\SyncProjectRepositoryJob;
use App\Domain\Repository\Models\ProjectRepository;

/**
 * Queues a resync for a linked repository.
 */
final class RequestRepositorySyncAction
{
    public function __invoke(ProjectRepository $repository): ProjectRepository
    {
        SyncProjectRepositoryJob::dispatch($repository->id);

        return $repository->fresh();
    }
}
