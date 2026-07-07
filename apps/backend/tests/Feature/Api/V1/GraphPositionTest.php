<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class GraphPositionTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_update_graph_node_positions(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);
        $system = System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'position_x' => 80,
            'position_y' => 80,
        ]);

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/projects/'.$project->id.'/graph/positions', [
                'positions' => [
                    ['systemId' => $system->id, 'x' => 240, 'y' => 360],
                ],
            ])
            ->assertOk()
            ->assertJsonPath('data.message', __('graph.positions_saved'));

        $this->assertSame(240.0, $system->fresh()->position_x);
        $this->assertSame(360.0, $system->fresh()->position_y);
    }

    public function test_auto_layout_repositions_overlapping_nodes(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);

        System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'auth',
            'category' => 'backend',
            'position_x' => 0,
            'position_y' => 0,
            'sort_order' => 1,
        ]);
        System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'billing',
            'category' => 'backend',
            'position_x' => 0,
            'position_y' => 0,
            'sort_order' => 2,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/projects/'.$project->id.'/graph/auto-layout');

        $response->assertOk()->assertJsonCount(2, 'data.nodes');

        $nodes = collect($response->json('data.nodes'));
        $first = $nodes->first()['position'];
        $second = $nodes->last()['position'];

        $this->assertNotSame($first['y'], $second['y']);
    }
}
