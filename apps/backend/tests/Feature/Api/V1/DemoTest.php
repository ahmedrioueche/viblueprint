<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class DemoTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_load_demo_blueprint(): void
    {
        $response = $this->getJson('/api/v1/demo');

        $response->assertOk()
            ->assertJsonPath('data.project.name', 'TaskFlow SaaS')
            ->assertJsonPath('data.graph.status', 'completed')
            ->assertJsonCount(6, 'data.graph.nodes')
            ->assertJsonCount(7, 'data.graph.edges')
            ->assertJsonCount(6, 'data.systems')
            ->assertJsonStructure([
                'data' => [
                    'project' => ['name', 'description', 'frontendStack', 'backendStack', 'databaseStack'],
                    'graph' => [
                        'blueprintId',
                        'projectId',
                        'version',
                        'status',
                        'nodes',
                        'edges',
                        'meta' => ['nodeCount', 'edgeCount', 'bounds', 'categories'],
                    ],
                    'systems' => [
                        '*' => [
                            'id',
                            'name',
                            'slug',
                            'what',
                            'why',
                            'samplePrompt',
                            'progress' => ['status'],
                        ],
                    ],
                ],
            ]);
    }

    public function test_demo_system_includes_read_only_learning_content(): void
    {
        $response = $this->getJson('/api/v1/demo');

        $auth = collect($response->json('data.systems'))->firstWhere('slug', 'authentication');

        $this->assertNotNull($auth);
        $this->assertSame('in_progress', $auth['progress']['status']);
        $this->assertNotEmpty($auth['samplePrompt']);
        $this->assertNotEmpty($auth['what']);
    }
}
