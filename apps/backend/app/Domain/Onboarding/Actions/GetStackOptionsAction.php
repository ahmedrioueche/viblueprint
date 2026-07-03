<?php

declare(strict_types=1);

namespace App\Domain\Onboarding\Actions;

/**
 * Builds the stack catalog for the onboarding wizard.
 */
final class GetStackOptionsAction
{
    /**
     * @return array<string, list<array<string, string>>>
     */
    public function __invoke(): array
    {
        $labels = __('stacks');

        return [
            'frontend' => $this->mapOptions(config('stacks.frontend', []), $labels['frontend'] ?? []),
            'backend' => $this->mapOptions(config('stacks.backend', []), $labels['backend'] ?? []),
            'database' => $this->mapOptions(config('stacks.database', []), $labels['database'] ?? []),
            'optionalFeatures' => $this->mapFeatureOptions(
                config('stacks.optional_features', []),
                $labels['optional_features'] ?? [],
            ),
        ];
    }

    /**
     * @param  list<string>  $values
     * @param  array<string, array<string, string>>  $labelMap
     * @return list<array<string, string>>
     */
    private function mapOptions(array $values, array $labelMap): array
    {
        return array_map(
            fn (string $value): array => [
                'value' => $value,
                'label' => $labelMap[$value]['label'] ?? $value,
            ],
            $values,
        );
    }

    /**
     * @param  list<string>  $values
     * @param  array<string, array<string, string>>  $labelMap
     * @return list<array<string, string>>
     */
    private function mapFeatureOptions(array $values, array $labelMap): array
    {
        return array_map(
            fn (string $value): array => [
                'value' => $value,
                'label' => $labelMap[$value]['label'] ?? $value,
                'description' => $labelMap[$value]['description'] ?? '',
            ],
            $values,
        );
    }
}
