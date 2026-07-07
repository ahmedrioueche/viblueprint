<?php

declare(strict_types=1);

namespace Tests\Feature\Api\V1;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Billing\Models\Subscription;
use App\Domain\Project\Models\Project;
use App\Domain\Prompt\Models\GeneratedPrompt;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use ZipArchive;

final class ExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_export_project_as_markdown(): void
    {
        [$user, $project, $system] = $this->seedExportProject();

        GeneratedPrompt::query()->create([
            'system_id' => $system->id,
            'user_id' => $user->id,
            'content' => 'Build the authentication module.',
            'stack_context' => [],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->get('/api/v1/projects/'.$project->id.'/export?format=markdown');

        $response->assertOk();
        $response->assertHeader('content-type', 'text/markdown; charset=UTF-8');
        $this->assertStringContainsString('# Demo Project', $response->getContent());
        $this->assertStringContainsString('Build the authentication module.', $response->getContent());
    }

    public function test_user_can_export_project_as_json(): void
    {
        [$user, $project] = $this->seedExportProject();

        $response = $this->actingAs($user, 'sanctum')
            ->get('/api/v1/projects/'.$project->id.'/export?format=json');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/json; charset=UTF-8');

        $payload = json_decode((string) $response->getContent(), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('1.0', $payload['schemaVersion']);
        $this->assertSame('Demo Project', $payload['project']['name']);
        $this->assertCount(1, $payload['systems']);
    }

    public function test_user_can_export_project_as_zip(): void
    {
        [$user, $project, $system] = $this->seedExportProject();

        GeneratedPrompt::query()->create([
            'system_id' => $system->id,
            'user_id' => $user->id,
            'content' => 'Prompt body',
            'stack_context' => [],
        ]);

        $response = $this->actingAs($user, 'sanctum')
            ->get('/api/v1/projects/'.$project->id.'/export?format=zip');

        $response->assertOk();
        $response->assertHeader('content-type', 'application/zip');

        $tempPath = tempnam(sys_get_temp_dir(), 'export-test-');
        $this->assertNotFalse($tempPath);
        file_put_contents($tempPath, $response->getContent());

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tempPath) === true);
        $this->assertNotFalse($zip->locateName('README.md'));
        $this->assertNotFalse($zip->locateName('AGENTS.md'));
        $this->assertNotFalse($zip->locateName('.cursor/rules/viblueprint.mdc'));
        $this->assertNotFalse($zip->locateName('viblueprint.json'));
        $this->assertNotFalse($zip->locateName('systems/authentication.md'));
        $this->assertNotFalse($zip->locateName('prompts/authentication.md'));
        $zip->close();

        @unlink($tempPath);
    }

    public function test_export_requires_supported_format(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        Blueprint::factory()->create(['project_id' => $project->id]);
        System::factory()->create(['blueprint_id' => $project->blueprints()->first()->id]);

        $this->actingAs($user, 'sanctum')
            ->getJson('/api/v1/projects/'.$project->id.'/export?format=pdf')
            ->assertUnprocessable();
    }

    /**
     * @return array{0: User, 1: Project, 2: System}
     */
    private function seedExportProject(): array
    {
        $user = User::factory()->create();
        Subscription::query()->create([
            'user_id' => $user->id,
            'plan' => 'pro',
            'status' => 'active',
        ]);
        $project = Project::factory()->create([
            'user_id' => $user->id,
            'name' => 'Demo Project',
            'description' => 'A demo architecture project.',
        ]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id, 'version' => 1]);
        $system = System::factory()->create([
            'blueprint_id' => $blueprint->id,
            'slug' => 'authentication',
            'name' => 'Authentication',
            'what' => 'Handles user login.',
            'why' => 'Secure access is required.',
            'when' => 'Early in the build.',
            'connections' => 'Connects to the API layer.',
            'implementation' => 'Use Sanctum tokens.',
        ]);

        return [$user, $project, $system];
    }
}
