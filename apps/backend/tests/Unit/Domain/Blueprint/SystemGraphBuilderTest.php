<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Blueprint;

use App\Domain\Blueprint\Services\SystemGraphBuilder;
use Tests\TestCase;

final class SystemGraphBuilderTest extends TestCase
{
    public function test_builds_dependencies_and_positions(): void
    {
        $builder = new SystemGraphBuilder;

        $definitions = [
            ['slug' => 'auth', 'category' => 'backend', 'dependsOn' => ['api']],
            ['slug' => 'api', 'category' => 'frontend', 'dependsOn' => []],
        ];

        $dependencies = $builder->buildDependencies($definitions);
        $positions = $builder->assignPositions($definitions);

        $this->assertCount(1, $dependencies);
        $this->assertSame('auth', $dependencies[0]['source_slug']);
        $this->assertArrayHasKey('auth', $positions);
        $this->assertGreaterThan($positions['api']['x'], $positions['auth']['x']);
    }
}
