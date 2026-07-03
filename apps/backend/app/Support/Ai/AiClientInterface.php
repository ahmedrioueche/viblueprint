<?php

declare(strict_types=1);

namespace App\Support\Ai;

interface AiClientInterface
{
    /**
     * @param  list<array{role: string, content: string}>  $messages
     * @param  array<string, mixed>  $options
     */
    public function chat(array $messages, array $options = []): string;
}
