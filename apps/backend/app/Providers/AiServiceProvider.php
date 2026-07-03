<?php

declare(strict_types=1);

namespace App\Providers;

use App\Support\Ai\AiClientInterface;
use App\Support\Ai\GeminiClient;
use Illuminate\Support\ServiceProvider;
use InvalidArgumentException;

final class AiServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(AiClientInterface::class, function (): AiClientInterface {
            return match (config('ai.provider')) {
                'gemini' => $this->app->make(GeminiClient::class),
                default => throw new InvalidArgumentException(
                    'Unsupported AI provider: '.(string) config('ai.provider'),
                ),
            };
        });
    }
}
