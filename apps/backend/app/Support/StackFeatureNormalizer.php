<?php

declare(strict_types=1);

namespace App\Support;

use Illuminate\Support\Str;

final class StackFeatureNormalizer
{
    /**
     * @param  list<string>  $features
     * @return list<string>
     */
    public static function normalize(array $features): array
    {
        return array_values(array_unique(array_map(
            fn (string $feature): string => Str::snake($feature),
            $features,
        )));
    }
}
