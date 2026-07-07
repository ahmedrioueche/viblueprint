<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Blueprint\Enums\DependencyType;
use App\Domain\Blueprint\Enums\SystemCategory;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Blueprint\Models\SystemDependency;
use App\Domain\Progress\Enums\SystemProgressStatus;
use App\Domain\Progress\Models\SystemProgress;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BuildPlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_build_plan_returns_dependency_aware_next_system(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 1]);

        $api = System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'api-layer',
            'name' => 'API Layer',
            'category' => SystemCategory::Backend,
            'sort_order' => 1,
        ]);
        $auth = System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'authentication',
            'name' => 'Authentication',
            'category' => SystemCategory::Backend,
            'sort_order' => 2,
        ]);

        SystemDependency::query()->create([
            'blueprint_id' => $blueprint->id,
            'source_system_id' => $auth->id,
            'target_system_id' => $api->id,
            'relationship_type' => DependencyType::DependsOn,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/build-plan');

        $response->assertOk()
            ->assertJsonPath('data.nextSystem.slug', 'api-layer')
            ->assertJsonPath('data.blockers', [])
            ->assertJsonPath('data.orderedSystems.0.slug', 'api-layer')
            ->assertJsonPath('data.orderedSystems.1.slug', 'authentication');
    }

    public function test_build_plan_recommends_prerequisite_before_dependent(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 1]);

        $api = System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'api-layer',
            'name' => 'API Layer',
            'sort_order' => 1,
        ]);
        $auth = System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'authentication',
            'name' => 'Authentication',
            'sort_order' => 2,
        ]);

        SystemDependency::query()->create([
            'blueprint_id' => $blueprint->id,
            'source_system_id' => $auth->id,
            'target_system_id' => $api->id,
            'relationship_type' => DependencyType::DependsOn,
        ]);

        SystemProgress::query()->create([
            'system_id' => $auth->id,
            'user_id' => $user->id,
            'status' => SystemProgressStatus::InProgress,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/build-plan');

        $response->assertOk()
            ->assertJsonPath('data.nextSystem.slug', 'api-layer')
            ->assertJsonPath('data.blockers', []);
    }

    public function test_build_plan_returns_blockers_when_no_unblocked_systems_remain(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 1]);

        $alpha = System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'alpha',
            'name' => 'Alpha',
            'sort_order' => 1,
        ]);
        $beta = System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'beta',
            'name' => 'Beta',
            'sort_order' => 2,
        ]);

        SystemDependency::query()->create([
            'blueprint_id' => $blueprint->id,
            'source_system_id' => $alpha->id,
            'target_system_id' => $beta->id,
            'relationship_type' => DependencyType::DependsOn,
        ]);
        SystemDependency::query()->create([
            'blueprint_id' => $blueprint->id,
            'source_system_id' => $beta->id,
            'target_system_id' => $alpha->id,
            'relationship_type' => DependencyType::DependsOn,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/build-plan');

        $response->assertOk()
            ->assertJsonPath('data.nextSystem.slug', 'alpha')
            ->assertJsonPath('data.blockers.0.slug', 'beta');
    }

    public function test_build_plan_uses_latest_completed_blueprint(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);

        $oldBlueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 1]);
        System::factory()->create(['blueprint_id' => $oldBlueprint->id, 'slug' => 'old-system', 'name' => 'Old System']);

        $latestBlueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 2]);
        System::factory()->create(['blueprint_id' => $latestBlueprint->id, 'slug' => 'latest-system', 'name' => 'Latest System']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/build-plan')
            ->assertOk()
            ->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.orderedSystems.0.slug', 'latest-system');
    }
}
