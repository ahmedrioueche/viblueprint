<?php

declare(strict_types=1);

namespace App\Domain\Demo\Services;

/**
 * Loads the public demo blueprint from a static JSON fixture.
 */
final class DemoBlueprintService
{
    /** @var array<string, mixed>|null */
    private ?array $payload = null;

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        if ($this->payload !== null) {
            return $this->payload;
        }

        $path = resource_path('demo/saas-blueprint.json');
        $contents = file_get_contents($path);

        if ($contents === false) {
            throw new \RuntimeException('Demo blueprint fixture is missing.');
        }

        /** @var array<string, mixed> $decoded */
        $decoded = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
        $this->payload = $decoded;

        return $this->payload;
    }

    /**
     * @return array<string, mixed>
     */
    public function project(): array
    {
        /** @var array<string, mixed> $project */
        $project = $this->payload()['project'];

        return $project;
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function systems(): array
    {
        /** @var list<array<string, mixed>> $systems */
        $systems = $this->payload()['systems'];

        return $systems;
    }

    /**
     * @return array<string, mixed>
     */
    public function graph(): array
    {
        /** @var array<string, mixed> $graph */
        $graph = $this->payload()['graph'];

        return $graph;
    }
}
