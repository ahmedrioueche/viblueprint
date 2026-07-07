<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Services;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use Illuminate\Support\Collection;

/**
 * Computes system-level differences between two blueprint versions.
 */
final class BlueprintComparisonService
{
    /** @var list<string> */
    private const CONTENT_FIELDS = [
        'name',
        'category',
        'what',
        'why',
        'when',
        'connections',
        'implementation',
    ];

    /**
     * @return array<string, mixed>
     */
    public function compare(Blueprint $from, Blueprint $to): array
    {
        $from->loadMissing(['systems' => fn ($query) => $query->orderBy('sort_order')]);
        $to->loadMissing(['systems' => fn ($query) => $query->orderBy('sort_order')]);

        /** @var Collection<string, System> $fromBySlug */
        $fromBySlug = $from->systems->keyBy('slug');
        /** @var Collection<string, System> $toBySlug */
        $toBySlug = $to->systems->keyBy('slug');

        $added = [];
        $removed = [];
        $changed = [];
        $unchanged = [];

        foreach ($toBySlug as $slug => $toSystem) {
            $fromSystem = $fromBySlug->get($slug);

            if ($fromSystem === null) {
                $added[] = $this->summarizeSystem($toSystem);

                continue;
            }

            $changedFields = $this->changedFields($fromSystem, $toSystem);

            if ($changedFields === []) {
                $unchanged[] = $this->summarizeSystem($toSystem);

                continue;
            }

            $changed[] = array_merge($this->summarizeSystem($toSystem), [
                'changedFields' => $changedFields,
            ]);
        }

        foreach ($fromBySlug as $slug => $fromSystem) {
            if (! $toBySlug->has($slug)) {
                $removed[] = $this->summarizeSystem($fromSystem);
            }
        }

        return [
            'from' => $this->summarizeBlueprint($from),
            'to' => $this->summarizeBlueprint($to),
            'summary' => [
                'addedCount' => count($added),
                'removedCount' => count($removed),
                'changedCount' => count($changed),
                'unchangedCount' => count($unchanged),
            ],
            'added' => $added,
            'removed' => $removed,
            'changed' => $changed,
            'unchanged' => $unchanged,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function summarizeBlueprint(Blueprint $blueprint): array
    {
        return [
            'id' => $blueprint->id,
            'version' => $blueprint->version,
            'status' => $blueprint->status->value,
            'generatedAt' => $blueprint->generated_at?->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function summarizeSystem(System $system): array
    {
        return [
            'id' => $system->id,
            'slug' => $system->slug,
            'name' => $system->name,
            'category' => $system->category->value,
        ];
    }

    /**
     * @return list<string>
     */
    private function changedFields(System $from, System $to): array
    {
        $changed = [];

        foreach (self::CONTENT_FIELDS as $field) {
            $fromValue = $field === 'category' ? $from->category->value : $from->{$field};
            $toValue = $field === 'category' ? $to->category->value : $to->{$field};

            if ($fromValue !== $toValue) {
                $changed[] = $field;
            }
        }

        return $changed;
    }
}
