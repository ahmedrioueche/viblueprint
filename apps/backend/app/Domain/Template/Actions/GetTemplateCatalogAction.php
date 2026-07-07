<?php

declare(strict_types=1);

namespace App\Domain\Template\Actions;

/**
 * Builds the project template catalog for onboarding and project creation.
 */
final class GetTemplateCatalogAction
{
    /**
     * @return list<array<string, mixed>>
     */
    public function __invoke(): array
    {
        $catalog = config('templates.catalog', []);
        $labels = __('templates');
        $stackLabels = __('stacks');

        $items = [];

        foreach ($catalog as $slug => $template) {
            $label = $labels[$slug] ?? [];

            $items[] = [
                'slug' => $slug,
                'name' => $label['name'] ?? $slug,
                'description' => $label['description'] ?? '',
                'icon' => $template['icon'] ?? 'layers',
                'featured' => (bool) ($template['featured'] ?? false),
                'curator' => $template['curator'] ?? 'ViBlueprint',
                'category' => $template['category'] ?? 'general',
                'frontendStack' => $template['frontend_stack'],
                'backendStack' => $template['backend_stack'],
                'databaseStack' => $template['database_stack'],
                'frontendStackLabel' => $stackLabels['frontend'][$template['frontend_stack']]['label'] ?? $template['frontend_stack'],
                'backendStackLabel' => $stackLabels['backend'][$template['backend_stack']]['label'] ?? $template['backend_stack'],
                'databaseStackLabel' => $stackLabels['database'][$template['database_stack']]['label'] ?? $template['database_stack'],
                'optionalFeatures' => $template['optional_features'] ?? [],
                'suggestedSystems' => $template['suggested_systems'] ?? [],
            ];
        }

        return $items;
    }
}
