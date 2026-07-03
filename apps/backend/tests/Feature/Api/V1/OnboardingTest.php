<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Onboarding\Enums\OnboardingStatus;
use App\Domain\Project\Enums\ProjectStatus;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    public function test_new_user_sees_required_status(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/auth/me')
            ->assertOk()
            ->assertJsonPath('data.onboardingStatus', OnboardingStatus::Required->value);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/onboarding')
            ->assertOk()
            ->assertJsonPath('data.status', OnboardingStatus::Required->value)
            ->assertJsonPath('data.currentStep', 'basics')
            ->assertJsonPath('data.completedSteps', [])
            ->assertJsonPath('data.draftProject', null);
    }

    public function test_saves_basics_step(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/onboarding', [
                'step' => 'basics',
                'name' => 'Task Manager',
                'description' => 'A collaborative task manager.',
            ]);

        $response->assertOk()
            ->assertJsonPath('data.status', OnboardingStatus::InProgress->value)
            ->assertJsonPath('data.currentStep', 'stacks')
            ->assertJsonPath('data.completedSteps', ['basics'])
            ->assertJsonPath('data.draftProject.name', 'Task Manager')
            ->assertJsonPath('data.draftProject.status', ProjectStatus::Draft->value);

        $this->assertDatabaseHas('projects', [
            'user_id' => $user->id,
            'name' => 'Task Manager',
            'status' => ProjectStatus::Draft->value,
        ]);
    }

    public function test_saves_stacks_and_features(): void
    {
        $user = User::factory()->create();
        $draft = Project::factory()->draft()->create([
            'user_id' => $user->id,
            'name' => 'Task Manager',
            'description' => 'A collaborative task manager.',
        ]);

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/onboarding', [
                'step' => 'stacks',
                'frontendStack' => 'vue',
                'backendStack' => 'laravel',
                'databaseStack' => 'postgresql',
            ])
            ->assertOk()
            ->assertJsonPath('data.currentStep', 'features')
            ->assertJsonPath('data.completedSteps', ['basics', 'stacks'])
            ->assertJsonPath('data.draftProject.frontendStack', 'vue');

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/onboarding', [
                'step' => 'features',
                'optionalFeatures' => ['authentication', 'fileUploads'],
            ])
            ->assertOk()
            ->assertJsonPath('data.currentStep', 'review')
            ->assertJsonPath('data.completedSteps', ['basics', 'stacks', 'features'])
            ->assertJsonPath('data.draftProject.optionalFeatures', ['authentication', 'file_uploads']);

        $draft->refresh();
        $this->assertSame('vue', $draft->frontend_stack?->value);
    }

    public function test_complete_dispatches_blueprint(): void
    {
        $user = User::factory()->create();
        Project::factory()->draft()->create([
            'user_id' => $user->id,
            'name' => 'Task Manager',
            'description' => 'A collaborative task manager.',
            'frontend_stack' => 'vue',
            'backend_stack' => 'laravel',
            'database_stack' => 'postgresql',
            'optional_features' => ['authentication'],
        ]);

        $this->fakeAi($this->sampleBlueprintAiResponse());

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/onboarding/complete');

        $response->assertAccepted()
            ->assertJsonPath('data.project.status', ProjectStatus::Active->value)
            ->assertJsonPath('data.blueprint.status', BlueprintStatus::Pending->value);

        $project = Project::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(ProjectStatus::Active, $project->status);

        $blueprint = Blueprint::query()->firstOrFail();
        $this->assertSame(BlueprintStatus::Completed, $blueprint->status);
        $this->assertGreaterThanOrEqual(8, $blueprint->systems()->count());
    }

    public function test_complete_fails_without_required_fields(): void
    {
        $user = User::factory()->create();
        Project::factory()->draft()->create([
            'user_id' => $user->id,
            'name' => 'Task Manager',
            'description' => null,
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/onboarding/complete')
            ->assertUnprocessable()
            ->assertJsonPath('code', 'ONBOARDING_NOT_READY');
    }

    public function test_completed_user_cannot_patch_onboarding(): void
    {
        $user = User::factory()->create();
        Project::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/onboarding', [
                'step' => 'basics',
                'name' => 'Another App',
            ])
            ->assertConflict()
            ->assertJsonPath('code', 'ONBOARDING_ALREADY_COMPLETED');
    }

    public function test_draft_hidden_from_project_list(): void
    {
        $user = User::factory()->create();
        Project::factory()->draft()->create(['user_id' => $user->id, 'name' => 'Draft Project']);
        Project::factory()->create(['user_id' => $user->id, 'name' => 'Active Project']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.name', 'Active Project');
    }

    public function test_rejects_review_step_on_patch(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/onboarding', [
                'step' => 'review',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_FAILED');
    }
}
