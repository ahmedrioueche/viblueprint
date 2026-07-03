<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BlueprintTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_request_blueprint_generation(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);

        $this->fakeAi($this->sampleBlueprintAiResponse());

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/projects/'.$project->id.'/blueprints');

        $response->assertAccepted()
            ->assertJsonPath('data.status', BlueprintStatus::Pending->value);

        $blueprint = Blueprint::query()->firstOrFail();
        $this->assertSame(BlueprintStatus::Completed, $blueprint->status);
        $this->assertGreaterThanOrEqual(8, $blueprint->systems()->count());
        $this->assertNotNull($blueprint->generated_at);
    }

    public function test_user_can_poll_blueprint_status(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->processing()->create(['project_id' => $project->id]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/blueprints/'.$blueprint->id.'/status')
            ->assertOk()
            ->assertJsonPath('data.status', BlueprintStatus::Processing->value);
    }

    public function test_user_can_view_completed_blueprint_graph(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);
        System::factory()->count(3)->create(['blueprint_id' => $blueprint->id]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/blueprints/'.$blueprint->id)
            ->assertOk()
            ->assertJsonCount(3, 'data.systems')
            ->assertJsonStructure([
                'data' => ['id', 'projectId', 'version', 'status', 'systems', 'dependencies'],
            ]);
    }

    public function test_user_cannot_access_another_users_blueprint(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);

        $this->actingAs($other, 'sanctum')
            ->getJson('/api/v1/blueprints/'.$blueprint->id)
            ->assertNotFound();
    }
}
