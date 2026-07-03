<?php

namespace Tests;

use App\Support\Ai\AiClientInterface;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Tests\Support\FakeAiClient;

abstract class TestCase extends BaseTestCase
{
    protected function fakeAi(string $response): void
    {
        $this->app->instance(AiClientInterface::class, new FakeAiClient($response));
    }

    protected function sampleBlueprintAiResponse(): string
    {
        return json_encode([
            'systems' => [
                ['slug' => 'routing', 'name' => 'Routing', 'category' => 'frontend', 'what' => 'Routes', 'why' => 'Navigation', 'when' => 'Early', 'connections' => 'Pages', 'implementation' => 'Vue Router', 'dependsOn' => []],
                ['slug' => 'state-management', 'name' => 'State Management', 'category' => 'frontend', 'what' => 'State', 'why' => 'Shared data', 'when' => 'Early', 'connections' => 'Components', 'implementation' => 'Pinia', 'dependsOn' => ['routing']],
                ['slug' => 'api-layer', 'name' => 'API Layer', 'category' => 'frontend', 'what' => 'API', 'why' => 'HTTP', 'when' => 'Early', 'connections' => 'Backend', 'implementation' => 'Typed client', 'dependsOn' => []],
                ['slug' => 'authentication', 'name' => 'Authentication', 'category' => 'backend', 'what' => 'Auth', 'why' => 'Identity', 'when' => 'Early', 'connections' => 'Users', 'implementation' => 'Sanctum', 'dependsOn' => ['api-layer']],
                ['slug' => 'authorization', 'name' => 'Authorization', 'category' => 'backend', 'what' => 'Authz', 'why' => 'Access', 'when' => 'After auth', 'connections' => 'Policies', 'implementation' => 'Policies', 'dependsOn' => ['authentication']],
                ['slug' => 'data-models', 'name' => 'Data Models', 'category' => 'backend', 'what' => 'Models', 'why' => 'Persistence', 'when' => 'Early', 'connections' => 'Database', 'implementation' => 'Eloquent', 'dependsOn' => []],
                ['slug' => 'database-schema', 'name' => 'Database Schema', 'category' => 'database', 'what' => 'Schema', 'why' => 'Storage', 'when' => 'Early', 'connections' => 'Models', 'implementation' => 'PostgreSQL migrations', 'dependsOn' => []],
                ['slug' => 'logging', 'name' => 'Logging', 'category' => 'infrastructure', 'what' => 'Logs', 'why' => 'Observability', 'when' => 'Early', 'connections' => 'All layers', 'implementation' => 'Structured logs', 'dependsOn' => []],
            ],
        ], JSON_THROW_ON_ERROR);
    }

    protected function samplePromptAiResponse(): string
    {
        return 'Implement the Authentication system using Laravel Sanctum with token-based API auth.';
    }
}
