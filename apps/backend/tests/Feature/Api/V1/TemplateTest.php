<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class TemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_list_templates(): void
    {
        $user = \App\Models\User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/templates');

        $response->assertOk()
            ->assertJsonCount(4, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'slug',
                        'name',
                        'description',
                        'frontendStack',
                        'backendStack',
                        'databaseStack',
                        'suggestedSystems',
                    ],
                ],
            ])
            ->assertJsonPath('data.0.slug', 'saas-auth-billing');
    }
}
