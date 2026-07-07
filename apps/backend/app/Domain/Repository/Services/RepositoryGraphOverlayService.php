<?php

declare(strict_types=1);

namespace App\Domain\Repository\Services;

use App\Domain\Repository\Models\ProjectRepository;

/**
 * Builds graph node repo status overlay from stored analysis.
 */
final class RepositoryGraphOverlayService
{
    /**
     * @return array<int, string>
     */
    public function overlayForRepository(?ProjectRepository $repository): array
    {
        if ($repository === null || $repository->analysis === null) {
            return [];
        }

        /** @var array<string, array{status?: string}> $systems */
        $systems = $repository->analysis['systems'] ?? [];
        $overlay = [];

        foreach ($systems as $systemId => $payload) {
            if (! isset($payload['status'])) {
                continue;
            }

            $overlay[(int) $systemId] = (string) $payload['status'];
        }

        return $overlay;
    }
}
