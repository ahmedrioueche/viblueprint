<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Project\Models\Project;
use App\Domain\Repository\Enums\RepositorySyncStatus;
use App\Domain\Repository\Models\ProjectRepository;
use App\Domain\Repository\Models\UserGithubToken;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

final class ProjectRepositoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_link_repository_and_sync_analysis(): void
    {
        Queue::fake();

        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create([
            'project_id' => $project->id,
            'status' => BlueprintStatus::Completed,
        ]);
        System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'authentication',
            'name' => 'Authentication',
        ]);

        UserGithubToken::query()->create([
            'user_id' => $user->id,
            'access_token' => 'gh-token',
            'scopes' => ['repo'],
        ]);

        Http::fake([
            'api.github.com/repos/acme/app' => Http::response([
                'id' => 999,
                'name' => 'app',
                'full_name' => 'acme/app',
                'owner' => ['login' => 'acme'],
                'default_branch' => 'main',
                'html_url' => 'https://github.com/acme/app',
            ]),
        ]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/projects/'.$project->id.'/repository', [
                'owner' => 'acme',
                'name' => 'app',
            ])
            ->assertAccepted()
            ->assertJsonPath('data.fullName', 'acme/app')
            ->assertJsonPath('data.syncStatus', RepositorySyncStatus::Pending->value);

        $this->assertDatabaseHas('project_repositories', [
            'project_id' => $project->id,
            'full_name' => 'acme/app',
        ]);

        Queue::assertPushed(\App\Domain\Repository\Jobs\SyncProjectRepositoryJob::class);
    }

    public function test_graph_includes_repo_status_overlay_after_sync(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create([
            'project_id' => $project->id,
            'status' => BlueprintStatus::Completed,
        ]);
        $system = System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'authentication',
            'name' => 'Authentication',
        ]);

        ProjectRepository::query()->create([
            'project_id' => $project->id,
            'user_id' => $user->id,
            'github_repo_id' => 999,
            'owner' => 'acme',
            'name' => 'app',
            'full_name' => 'acme/app',
            'default_branch' => 'main',
            'html_url' => 'https://github.com/acme/app',
            'sync_status' => RepositorySyncStatus::Completed,
            'analysis' => [
                'systems' => [
                    (string) $system->id => [
                        'status' => 'likely_done',
                        'matchedPaths' => ['app/Http/Controllers/AuthController.php'],
                        'matchCount' => 3,
                    ],
                ],
            ],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/graph');

        $response->assertOk()
            ->assertJsonPath('data.meta.repositoryLinked', true)
            ->assertJsonPath('data.nodes.0.repoStatus', 'likely_done');
    }

    public function test_linking_requires_github_connection(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user, 'sanctum')
            ->postJson('/api/v1/projects/'.$project->id.'/repository', [
                'owner' => 'acme',
                'name' => 'app',
            ])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'GITHUB_NOT_CONNECTED');
    }
}
