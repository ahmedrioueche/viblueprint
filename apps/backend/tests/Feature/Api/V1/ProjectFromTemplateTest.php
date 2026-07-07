<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class ProjectFromTemplateTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_create_project_from_template(): void
    {
        Queue::fake();

        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/projects/from-template', [
            'template' => 'saas-auth-billing',
            'name' => 'My SaaS',
        ]);

        $response->assertAccepted()
            ->assertJsonPath('data.project.name', 'My SaaS')
            ->assertJsonPath('data.project.templateSlug', 'saas-auth-billing')
            ->assertJsonPath('data.project.frontendStack', 'vue')
            ->assertJsonPath('data.blueprint.version', 1);

        $this->assertDatabaseHas('projects', [
            'user_id' => $user->id,
            'name' => 'My SaaS',
            'template_slug' => 'saas-auth-billing',
        ]);

        $project = Project::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(1, Blueprint::query()->where('project_id', $project->id)->count());
    }

    public function test_unknown_template_returns_validation_error(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/projects/from-template', ['template' => 'unknown-template'])
            ->assertUnprocessable();
    }
}
