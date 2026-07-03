<?php

declare(strict_types=1);

namespace App\Support\Ai;

use App\Domain\Blueprint\Exceptions\BlueprintGenerationException;
use JsonException;

/**
 * Parses structured JSON blueprint output from LLM responses.
 */
final class AiBlueprintResponseParser
{
    /**
     * @return array{systems: list<array<string, mixed>>}
     */
    public function parse(string $raw): array
    {
        $json = $this->extractJson($raw);

        try {
            /** @var array<string, mixed> $decoded */
            $decoded = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        } catch (JsonException $exception) {
            throw new BlueprintGenerationException(__('errors.blueprint_generation_failed'), previous: $exception);
        }

        if (! isset($decoded['systems']) || ! is_array($decoded['systems']) || $decoded['systems'] === []) {
            throw new BlueprintGenerationException(__('errors.blueprint_generation_failed'));
        }

        return $decoded;
    }

    private function extractJson(string $raw): string
    {
        $trimmed = trim($raw);

        if (preg_match('/```(?:json)?\s*(\{.*\})\s*```/s', $trimmed, $matches) === 1) {
            return $matches[1];
        }

        return $trimmed;
    }
}
