<?php

declare(strict_types=1);

namespace App\Domain\Share\Actions;

use App\Domain\Project\Models\Project;
use App\Domain\Share\Models\ProjectInvitation;
use App\Models\User;
use Illuminate\Support\Str;

final class CreateProjectInvitationAction
{
    public function __invoke(User $user, Project $project, string $email, string $role = 'viewer'): ProjectInvitation
    {
        return ProjectInvitation::query()->updateOrCreate(
            [
                'project_id' => $project->id,
                'email' => strtolower($email),
            ],
            [
                'invited_by' => $user->id,
                'role' => $role,
                'token' => Str::random(48),
                'expires_at' => now()->addDays(14),
                'accepted_at' => null,
            ],
        );
    }
}
