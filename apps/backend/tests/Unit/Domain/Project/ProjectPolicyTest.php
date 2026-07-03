<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Project;

use App\Domain\Project\Models\Project;
use App\Domain\Project\Policies\ProjectPolicy;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class ProjectPolicyTest extends TestCase
{
    use RefreshDatabase;

    private ProjectPolicy $policy;

    protected function setUp(): void
    {
        parent::setUp();

        $this->policy = new ProjectPolicy;
    }

    public function test_owner_can_view_update_and_delete_project(): void
    {
        $user = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $user->id]);

        $this->assertTrue($this->policy->view($user, $project));
        $this->assertTrue($this->policy->update($user, $project));
        $this->assertTrue($this->policy->delete($user, $project));
    }

    public function test_other_user_cannot_view_update_or_delete_project(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = Project::factory()->create(['user_id' => $owner->id]);

        $this->assertFalse($this->policy->view($other, $project));
        $this->assertFalse($this->policy->update($other, $project));
        $this->assertFalse($this->policy->delete($other, $project));
    }

    public function test_authenticated_user_can_create_and_list_projects(): void
    {
        $user = User::factory()->create();

        $this->assertTrue($this->policy->create($user));
        $this->assertTrue($this->policy->viewAny($user));
    }
}
