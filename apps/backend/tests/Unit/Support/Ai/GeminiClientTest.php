<?php

declare(strict_types=1);

namespace Tests\Unit\Support\Ai;

use App\Support\Ai\AiClientInterface;
use App\Support\Ai\Exceptions\AiProviderException;
use App\Support\Ai\GeminiClient;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class GeminiClientTest extends TestCase
{
    public function test_chat_returns_gemini_response_text(): void
    {
        Config::set('ai.api_key', 'test-api-key');
        Config::set('ai.model', 'gemini-2.0-flash');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    [
                        'content' => [
                            'parts' => [
                                ['text' => '{"systems":[]}'],
                            ],
                        ],
                    ],
                ],
            ]),
        ]);

        $client = app(AiClientInterface::class);

        $this->assertInstanceOf(GeminiClient::class, $client);

        $response = $client->chat([
            ['role' => 'user', 'content' => 'Generate a blueprint'],
        ]);

        $this->assertSame('{"systems":[]}', $response);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.0-flash:generateContent'
                && $request->hasHeader('x-goog-api-key', 'test-api-key')
                && $request['contents'][0]['parts'][0]['text'] === 'Generate a blueprint';
        });
    }

    public function test_chat_maps_assistant_role_to_model(): void
    {
        Config::set('ai.api_key', 'test-api-key');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([
                'candidates' => [
                    ['content' => ['parts' => [['text' => 'ok']]]],
                ],
            ]),
        ]);

        app(AiClientInterface::class)->chat([
            ['role' => 'user', 'content' => 'Hello'],
            ['role' => 'assistant', 'content' => 'Hi'],
            ['role' => 'user', 'content' => 'Again'],
        ]);

        Http::assertSent(function ($request): bool {
            return $request['contents'][1]['role'] === 'model';
        });
    }

    public function test_chat_throws_when_api_key_missing(): void
    {
        Config::set('ai.api_key', '');

        $this->expectException(AiProviderException::class);
        $this->expectExceptionMessage(__('errors.ai_missing_api_key'));

        app(AiClientInterface::class)->chat([
            ['role' => 'user', 'content' => 'Hello'],
        ]);
    }

    public function test_chat_throws_rate_limit_error(): void
    {
        Config::set('ai.api_key', 'test-api-key');

        Http::fake([
            'generativelanguage.googleapis.com/*' => Http::response([], 429),
        ]);

        try {
            app(AiClientInterface::class)->chat([
                ['role' => 'user', 'content' => 'Hello'],
            ]);
        } catch (AiProviderException $exception) {
            $this->assertSame('AI_RATE_LIMITED', $exception->errorCode());
            $this->assertSame(429, $exception->statusCode());

            return;
        }

        $this->fail('Expected AiProviderException was not thrown.');
    }
}
