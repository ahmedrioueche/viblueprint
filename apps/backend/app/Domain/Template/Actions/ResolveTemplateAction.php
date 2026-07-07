<?php

declare(strict_types=1);

namespace App\Domain\Template\Actions;

use App\Domain\Template\Exceptions\UnknownTemplateException;

/**
 * Resolves a template slug to its config definition and labels.
 */
final class ResolveTemplateAction
{
    /**
     * @return array{slug: string, config: array<string, mixed>, labels: array<string, string>}
     */
    public function __invoke(string $slug): array
    {
        $catalog = config('templates.catalog', []);

        if (! isset($catalog[$slug])) {
            throw UnknownTemplateException::forSlug($slug);
        }

        $labels = __('templates.'.$slug);

        if (! is_array($labels)) {
            $labels = [];
        }

        return [
            'slug' => $slug,
            'config' => $catalog[$slug],
            'labels' => $labels,
        ];
    }
}
