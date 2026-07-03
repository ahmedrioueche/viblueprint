<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class StackTest extends TestCase
{
    use RefreshDatabase;

    public function test_returns_mvp_options(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/stacks');

        $response->assertOk()
            ->assertJsonPath('data.frontend.0.value', config('stacks.frontend.0'))
            ->assertJsonPath('data.backend.0.value', config('stacks.backend.0'))
            ->assertJsonPath('data.database.0.value', config('stacks.database.0'))
            ->assertJsonPath('data.optionalFeatures.0.value', config('stacks.optional_features.0'))
            ->assertJsonStructure([
                'data' => [
                    'frontend' => [['value', 'label']],
                    'backend' => [['value', 'label']],
                    'database' => [['value', 'label']],
                    'optionalFeatures' => [['value', 'label', 'description']],
                ],
            ]);
    }
}
