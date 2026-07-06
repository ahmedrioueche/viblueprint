<?php

declare(strict_types=1);

namespace App\Support\Ai;

use App\Support\Ai\Exceptions\AiProviderException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;

/**
 * Google Gemini API client for blueprint and prompt generation.
 */
final class GeminiClient implements AiClientInterface
{
    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     */
    public function chat(array $messages, array $options = []): string
    {
        $apiKey = (string) config('ai.api_key');

        if ($apiKey === '') {
            throw new AiProviderException(__('errors.ai_missing_api_key'));
        }

        $model = (string) ($options['model'] ?? config('ai.model'));
        $providerConfig = config('ai.providers.gemini');
        $baseUrl = rtrim((string) $providerConfig['base_url'], '/');
        $timeout = (int) ($options['timeout'] ?? config('ai.timeout'));
        $maxRetries = (int) $providerConfig['max_retries'];
        $retryDelayMs = (int) $providerConfig['retry_delay_ms'];

        $url = "{$baseUrl}/models/{$model}:generateContent";

        try {
            $response = Http::retry($maxRetries, $retryDelayMs, throw: false)
                ->timeout($timeout)
                ->withHeaders(['x-goog-api-key' => $apiKey])
                ->post($url, [
                    'contents' => $this->formatMessages($messages),
                    'generationConfig' => [
                        'temperature' => $options['temperature'] ?? 0.7,
                    ],
                ])
                ->throw();
        } catch (ConnectionException $exception) {
            throw new AiProviderException(__('errors.ai_provider_error'), previous: $exception);
        } catch (RequestException $exception) {
            $status = $exception->response?->status();

            if ($status === 429) {
                throw new AiProviderException(__('errors.ai_rate_limited'), errorCode: 'AI_RATE_LIMITED', statusCode: 429, previous: $exception);
            }

            throw new AiProviderException(__('errors.ai_provider_error'), previous: $exception);
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text');

        if (! is_string($text) || $text === '') {
            throw new AiProviderException(__('errors.ai_provider_error'));
        }

        return $text;
    }

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @return list<array{role: string, parts: list<array{text: string}>}>
     */
    private function formatMessages(array $messages): array
    {
        return array_map(
            fn (array $message): array => [
                'role' => $this->mapRole($message['role']),
                'parts' => [
                    ['text' => $message['content']],
                ],
            ],
            $messages,
        );
    }

    private function mapRole(string $role): string
    {
        return match ($role) {
            'assistant' => 'model',
            'system' => 'user',
            default => $role,
        };
    }
}
