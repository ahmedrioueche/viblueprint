<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Blueprint\Enums\SystemCategory;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BlueprintCompareTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_compare_two_blueprint_versions(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);

        $fromBlueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 1]);
        $sharedAuthFields = [
            'name' => 'Authentication',
            'category' => SystemCategory::Backend,
            'why' => 'Secure access is required.',
            'when' => 'Early in the build.',
            'connections' => 'Connects to the API layer.',
            'implementation' => 'Use Sanctum tokens.',
        ];

        System::factory()->create(array_merge($sharedAuthFields, [
            'blueprint_id' => $fromBlueprint->id,
            'slug' => 'authentication',
            'what' => 'Old auth description',
        ]));
        System::factory()->create([
            'blueprint_id' => $fromBlueprint->id,
            'slug' => 'legacy-cache',
            'name' => 'Legacy Cache',
        ]);

        $toBlueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 2]);
        System::factory()->create(array_merge($sharedAuthFields, [
            'blueprint_id' => $toBlueprint->id,
            'slug' => 'authentication',
            'what' => 'New auth description',
        ]));
        System::factory()->create([
            'blueprint_id' => $toBlueprint->id,
            'slug' => 'api-layer',
            'name' => 'API Layer',
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/blueprints/compare?from='.$fromBlueprint->id.'&to='.$toBlueprint->id);

        $response->assertOk()
            ->assertJsonPath('data.from.version', 1)
            ->assertJsonPath('data.to.version', 2)
            ->assertJsonPath('data.summary.addedCount', 1)
            ->assertJsonPath('data.summary.removedCount', 1)
            ->assertJsonPath('data.summary.changedCount', 1)
            ->assertJsonPath('data.added.0.slug', 'api-layer')
            ->assertJsonPath('data.removed.0.slug', 'legacy-cache')
            ->assertJsonPath('data.changed.0.slug', 'authentication')
            ->assertJsonPath('data.changed.0.changedFields', ['what']);
    }

    public function test_compare_requires_different_versions(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 1]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/blueprints/compare?from='.$blueprint->id.'&to='.$blueprint->id)
            ->assertUnprocessable();
    }

    public function test_user_cannot_compare_blueprints_from_another_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $otherProject = Project::factory()->create(['user_id' => $user->id]);

        $fromBlueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 1]);
        $foreignBlueprint = Blueprint::factory()->create(['project_id' => $otherProject->id, 'version' => 1]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/blueprints/compare?from='.$fromBlueprint->id.'&to='.$foreignBlueprint->id)
            ->assertUnprocessable();
    }
}
