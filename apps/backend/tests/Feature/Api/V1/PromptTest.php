<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class PromptTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_generate_prompt_for_system(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);
        $system = System::factory()->create(['blueprint_id' => $blueprint->id]);

        $this->fakeAi($this->samplePromptAiResponse());

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/systems/'.$system->id.'/prompts')
            ->assertCreated()
            ->assertJsonPath('data.systemId', $system->id)
            ->assertJsonPath('data.implementationPath', 'mvp')
            ->assertJsonPath('data.content', $this->samplePromptAiResponse());

        $this->assertDatabaseCount('generated_prompts', 1);
    }

    public function test_user_can_generate_production_prompt(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);
        $system = System::factory()->create(['blueprint_id' => $blueprint->id]);

        $this->fakeAi($this->samplePromptAiResponse());

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/systems/'.$system->id.'/prompts', [
                'implementationPath' => 'production',
            ])
            ->assertCreated()
            ->assertJsonPath('data.implementationPath', 'production');
    }

    public function test_user_can_defer_system(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);
        $system = System::factory()->create(['blueprint_id' => $blueprint->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/systems/'.$system->id.'/defer')
            ->assertOk()
            ->assertJsonPath('data.status', 'deferred');

        $this->assertDatabaseHas('system_progress', [
            'system_id' => $system->id,
            'status' => 'deferred',
        ]);
    }

    public function test_user_can_filter_prompt_history_by_path(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);
        $system = System::factory()->create(['blueprint_id' => $blueprint->id]);

        $this->fakeAi($this->samplePromptAiResponse());
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/systems/'.$system->id.'/prompts', [
            'implementationPath' => 'mvp',
        ]);

        $this->fakeAi('Production prompt');
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/systems/'.$system->id.'/prompts', [
            'implementationPath' => 'production',
        ]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/systems/'.$system->id.'/prompts?path=production')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.implementationPath', 'production');
    }

    public function test_user_can_list_prompt_history(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);
        $system = System::factory()->create(['blueprint_id' => $blueprint->id]);

        $this->fakeAi($this->samplePromptAiResponse());

        $this->actingAs($user, 'sanctum')->postJson('/api/v1/systems/'.$system->id.'/prompts');
        $this->fakeAi('Second prompt response');
        $this->actingAs($user, 'sanctum')->postJson('/api/v1/systems/'.$system->id.'/prompts');

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/systems/'.$system->id.'/prompts')
            ->assertOk()
            ->assertJsonCount(2, 'data');
    }
}
