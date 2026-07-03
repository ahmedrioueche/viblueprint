<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Blueprint;

use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Policies\BlueprintPolicy;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class BlueprintPolicyTest extends TestCase
{
    use RefreshDatabase;

    private BlueprintPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();
        $this->policy = new BlueprintPolicy;
    }

    public function test_owner_can_view_blueprint(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);

        $this->assertTrue($this->policy->view($user, $blueprint));
    }

    public function test_other_user_cannot_view_blueprint(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);
        $blueprint = Blueprint::factory()->create(['project_id' => $project->id]);

        $this->assertFalse($this->policy->view($other, $blueprint));
    }
}
