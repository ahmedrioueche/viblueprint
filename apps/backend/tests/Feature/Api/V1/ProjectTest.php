<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_authenticated_user_can_create_project(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')->postJson('/api/v1/projects', [
            'name' => 'Task Manager App',
            'description' => 'A collaborative task manager.',
            'frontendStack' => 'vue',
            'backendStack' => 'laravel',
            'databaseStack' => 'postgresql',
            'optionalFeatures' => ['authentication', 'fileUploads'],
        ]);

        $response->assertCreated()
            ->assertJsonPath('data.name', 'Task Manager App')
            ->assertJsonPath('data.frontendStack', 'vue')
            ->assertJsonPath('data.optionalFeatures', ['authentication', 'file_uploads']);

        $this->assertDatabaseHas('projects', [
            'user_id' => $user->id,
            'name' => 'Task Manager App',
        ]);
    }

    public function test_authenticated_user_can_list_own_projects(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        Project::factory()->count(2)->create(['user_id' => $user->id]);
        Project::factory()->create(['user_id' => $otherUser->id]);

        $response = $this->actingAs($user, 'sanctum')->getJson('/api/v1/projects');

        $response->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.total', 2);
    }

    public function test_user_can_filter_projects_by_name(): void
    {
        $user = User::factory()->create();

        Project::factory()->create(['user_id' => $user->id, 'name' => 'Task Manager']);
        Project::factory()->create(['user_id' => $user->id, 'name' => 'Blog Platform']);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects?filter[name]=Task');

        $response->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Task Manager');
    }

    public function test_user_can_view_own_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id)
            ->assertOk()
            ->assertJsonPath('data.id', $project->id);
    }

    public function test_user_cannot_view_another_users_project(): void
    {
        $owner = User::factory()->create();
        $intruder = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $this->actingAs($intruder, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id)
            ->assertNotFound();
    }

    public function test_user_can_update_own_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->putJson('/api/v1/projects/'.$project->id, [
                'name' => 'Updated Name',
                'description' => 'Updated description',
                'frontendStack' => 'react',
                'backendStack' => 'nestjs',
                'databaseStack' => 'mysql',
                'optionalFeatures' => ['payments'],
            ])
            ->assertOk()
            ->assertJsonPath('data.name', 'Updated Name')
            ->assertJsonPath('data.frontendStack', 'react');
    }

    public function test_user_can_delete_own_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->deleteJson('/api/v1/projects/'.$project->id)
            ->assertNoContent();

        $this->assertSoftDeleted('projects', ['id' => $project->id]);
    }

    public function test_guest_cannot_access_projects(): void
    {
        $this->getJson('/api/v1/projects')->assertUnauthorized();
    }

    public function test_create_project_validation_fails_with_invalid_stack(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/projects', [
                'name' => 'Test',
                'description' => 'Test',
                'frontendStack' => 'invalid_stack',
                'backendStack' => 'laravel',
                'databaseStack' => 'postgresql',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_FAILED');
    }
}
