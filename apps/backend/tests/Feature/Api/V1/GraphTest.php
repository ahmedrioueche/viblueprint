<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Blueprint\Enums\BlueprintStatus;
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

final class GraphTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_load_blueprint_graph(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 1]);

        $auth = System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'authentication',
            'name' => 'Authentication',
            'category' => SystemCategory::Backend,
            'position_x' => 320,
            'position_y' => 80,
        ]);
        $api = System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'api-layer',
            'name' => 'API Layer',
            'category' => SystemCategory::Frontend,
            'position_x' => 80,
            'position_y' => 80,
        ]);

        $dependency = SystemDependency::query()->create([
            'blueprint_id' => $blueprint->id,
            'source_system_id' => $auth->id,
            'target_system_id' => $api->id,
            'relationship_type' => DependencyType::DependsOn,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/blueprints/'.$blueprint->id.'/graph');

        $response->assertOk()
            ->assertJsonPath('data.status', BlueprintStatus::Completed->value)
            ->assertJsonCount(2, 'data.nodes')
            ->assertJsonCount(1, 'data.edges')
            ->assertJsonPath('data.edges.0.id', $dependency->id)
            ->assertJsonPath('data.meta.nodeCount', 2)
            ->assertJsonPath('data.meta.bounds.minX', 80)
            ->assertJsonPath('data.meta.bounds.maxX', 320);

        $nodes = collect($response->json('data.nodes'))->keyBy('slug');
        $this->assertSame(1, $nodes['authentication']['outgoingCount']);
        $this->assertSame(1, $nodes['api-layer']['incomingCount']);

        $response->assertJsonStructure([
                'data' => [
                    'blueprintId',
                    'projectId',
                    'version',
                    'nodes',
                    'edges',
                    'meta' => ['nodeCount', 'edgeCount', 'bounds', 'categories'],
                ],
            ]);
    }

    public function test_project_graph_resolves_latest_completed_version(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);

        $oldBlueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 1]);
        System::factory()->create(['blueprint_id' => $oldBlueprint->id, 'name' => 'Old System']);

        $latestBlueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 2]);
        System::factory()->create(['blueprint_id' => $latestBlueprint->id, 'name' => 'Latest System']);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/graph')
            ->assertOk()
            ->assertJsonPath('data.blueprintId', $latestBlueprint->id)
            ->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.nodes.0.name', 'Latest System');
    }

    public function test_project_graph_returns_generating_state(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->processing()->create(['project_id' => $project->id]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/graph')
            ->assertOk()
            ->assertJsonPath('data.status', 'generating')
            ->assertJsonPath('data.blueprintId', $blueprint->id)
            ->assertJsonPath('data.pollUrl', '/api/v1/blueprints/'.$blueprint->id.'/status')
            ->assertJsonCount(0, 'data.nodes');
    }

    public function test_blueprint_graph_returns_not_ready_while_processing(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->pending()->create(['project_id' => $project->id]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/blueprints/'.$blueprint->id.'/graph')
            ->assertConflict()
            ->assertJsonPath('code', 'BLUEPRINT_NOT_READY');
    }

    public function test_failed_blueprint_graph_returns_empty_nodes_with_status(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->failed()->create(['project_id' => $project->id]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/blueprints/'.$blueprint->id.'/graph')
            ->assertOk()
            ->assertJsonPath('data.status', BlueprintStatus::Failed->value)
            ->assertJsonPath('data.statusMessage', 'Generation failed')
            ->assertJsonCount(0, 'data.nodes');
    }

    public function test_project_graph_not_found_when_no_blueprint(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/graph')
            ->assertNotFound()
            ->assertJsonPath('code', 'PROJECT_GRAPH_NOT_FOUND');
    }

    public function test_graph_can_filter_by_category(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);

        System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'category' => SystemCategory::Backend,
            'name' => 'Auth',
        ]);
        System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'category' => SystemCategory::Frontend,
            'name' => 'Routing',
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/blueprints/'.$blueprint->id.'/graph?category=backend')
            ->assertOk()
            ->assertJsonCount(1, 'data.nodes')
            ->assertJsonPath('data.nodes.0.name', 'Auth');
    }

    public function test_graph_can_filter_by_progress(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);

        $completed = System::factory()->create(['blueprint_id' => $blueprint->id, 'name' => 'Done']);
        $pending = System::factory()->create(['blueprint_id' => $blueprint->id, 'name' => 'Todo']);

        SystemProgress::query()->create([
            'system_id' => $completed->id,
            'user_id' => $user->id,
            'status' => SystemProgressStatus::Completed,
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/blueprints/'.$blueprint->id.'/graph?progress=completed')
            ->assertOk()
            ->assertJsonCount(1, 'data.nodes')
            ->assertJsonPath('data.nodes.0.name', 'Done');
    }

    public function test_system_detail_includes_graph_context(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 2]);
        $target = System::factory()->create(['blueprint_id' => $blueprint->id, 'slug' => 'api-layer']);
        $system = System::factory()->create(['blueprint_id' => $blueprint->id, 'slug' => 'authentication']);

        SystemDependency::query()->create([
            'blueprint_id' => $blueprint->id,
            'source_system_id' => $system->id,
            'target_system_id' => $target->id,
            'relationship_type' => DependencyType::DependsOn,
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/systems/'.$system->id)
            ->assertOk()
            ->assertJsonPath('data.projectId', $project->id)
            ->assertJsonPath('data.blueprintId', $blueprint->id)
            ->assertJsonPath('data.version', 2)
            ->assertJsonPath('data.neighborIds', [$target->id]);
    }

    public function test_user_cannot_access_another_users_graph(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);
        System::factory()->create(['blueprint_id' => $blueprint->id]);

        $this->actingAs($other, 'sanctum')
            ->getJson('/api/v1/blueprints/'.$blueprint->id.'/graph')
            ->assertNotFound();

        $this->actingAs($other, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/graph')
            ->assertNotFound();
    }
}
