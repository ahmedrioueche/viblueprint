<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Support\Ai\AiClientInterface;

final class FakeAiClient implements AiClientInterface
{
    public function __construct(
        private readonly string $response,
    ) {}

    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     */
    public function chat(array $messages, array $options = []): string
    {
        return $this->response;
    }
}
