<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Repository;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use App\Domain\Repository\Enums\RepoSystemStatus;
use App\Domain\Repository\Models\ProjectRepository;
use App\Domain\Repository\Services\RepositoryAnalysisService;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class RepositoryAnalysisServiceTest extends TestCase
{
    public function test_analyze_marks_authentication_as_likely_done_when_paths_match(): void
    {
        Http::fake([
            'api.github.com/repos/acme/app' => Http::response([
                'id' => 1,
                'default_branch' => 'main',
            ]),
            'api.github.com/repos/acme/app/git/ref/heads/main' => Http::response([
                'object' => ['sha' => 'abc123'],
            ]),
            'api.github.com/repos/acme/app/git/trees/abc123*' => Http::response([
                'tree' => [
                    ['path' => 'app/Http/Controllers/AuthController.php'],
                    ['path' => 'routes/auth.php'],
                    ['path' => 'app/Models/User.php'],
                    ['path' => 'config/auth.php'],
                ],
            ]),
        ]);

        $blueprint = new Blueprint;
        $system = new System([
            'slug' => 'authentication',
            'name' => 'Authentication',
        ]);
        $system->id = 10;
        $blueprint->setRelation('systems', collect([$system]));

        $repository = new ProjectRepository([
            'owner' => 'acme',
            'name' => 'app',
            'default_branch' => 'main',
        ]);

        $service = app(RepositoryAnalysisService::class);
        $analysis = $service->analyze($repository, $blueprint, 'token');

        $this->assertSame(
            RepoSystemStatus::LikelyDone->value,
            $analysis['systems']['10']['status'],
        );
    }
}
