<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Blueprint\Enums\DependencyType;
use App\Domain\Blueprint\Enums\SystemCategory;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Blueprint\Models\SystemDependency;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectHealthTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_load_project_health(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create([
            'user_id' => $user->id,
            'optional_features' => ['authentication', 'payments'],
        ]);
        $blueprint = Blueprint::factory()->create([
            'project_id' => $project->id,
            'status' => BlueprintStatus::Completed,
        ]);

        System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'authentication',
            'name' => 'Authentication',
            'category' => SystemCategory::Backend,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/health');

        $response->assertOk()
            ->assertJsonStructure([
                'data' => [
                    'projectId',
                    'blueprintId',
                    'version',
                    'score',
                    'grade',
                    'issues',
                ],
            ])
            ->assertJsonPath('data.projectId', $project->id);

        $issues = collect($response->json('data.issues'));
        $this->assertTrue($issues->contains('code', 'missing_payments'));
    }

    public function test_health_detects_dependency_cycle(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create([
            'project_id' => $project->id,
            'status' => BlueprintStatus::Completed,
        ]);

        $a = System::factory()->create(['blueprint_id' => $blueprint->id, 'slug' => 'system-a', 'name' => 'System A']);
        $b = System::factory()->create(['blueprint_id' => $blueprint->id, 'slug' => 'system-b', 'name' => 'System B']);

        SystemDependency::query()->create([
            'blueprint_id' => $blueprint->id,
            'source_system_id' => $a->id,
            'target_system_id' => $b->id,
            'relationship_type' => DependencyType::DependsOn,
        ]);
        SystemDependency::query()->create([
            'blueprint_id' => $blueprint->id,
            'source_system_id' => $b->id,
            'target_system_id' => $a->id,
            'relationship_type' => DependencyType::DependsOn,
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/health');

        $response->assertOk();

        $issues = collect($response->json('data.issues'));
        $this->assertTrue($issues->contains('code', 'dependency_cycle'));
    }
}
