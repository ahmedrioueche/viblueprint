<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Blueprint\Models\SystemDependency;
use App\Domain\Blueprint\Enums\DependencyType;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class SystemTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_view_system_detail(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);
        $target = System::factory()->create(['blueprint_id' => $blueprint->id, 'slug' => 'api-layer', 'name' => 'API Layer']);
        $system = System::factory()->create(['blueprint_id' => $blueprint->id, 'slug' => 'authentication', 'name' => 'Authentication']);

        SystemDependency::query()->create([
            'blueprint_id' => $blueprint->id,
            'source_system_id' => $system->id,
            'target_system_id' => $target->id,
            'relationship_type' => DependencyType::DependsOn,
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/systems/'.$system->id)
            ->assertOk()
            ->assertJsonPath('data.slug', 'authentication')
            ->assertJsonPath('data.what', $system->what)
            ->assertJsonCount(1, 'data.dependencies');
    }

    public function test_user_can_update_system_progress(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);
        $system = System::factory()->create(['blueprint_id' => $blueprint->id]);

        $this->actingAs($user, 'sanctum')
            ->patchJson('/api/v1/systems/'.$system->id.'/progress', [
                'status' => 'in_progress',
                'notes' => 'Started Sanctum setup',
            ])
            ->assertOk()
            ->assertJsonPath('data.progress.status', 'in_progress')
            ->assertJsonPath('data.progress.notes', 'Started Sanctum setup');

        $this->assertDatabaseHas('system_progress', [
            'system_id' => $system->id,
            'user_id' => $user->id,
            'status' => 'in_progress',
        ]);
    }

    public function test_user_cannot_access_another_users_system(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);
        $system = System::factory()->create(['blueprint_id' => $blueprint->id]);

        $this->actingAs($other, 'sanctum')
            ->getJson('/api/v1/systems/'.$system->id)
            ->assertNotFound();
    }
}
