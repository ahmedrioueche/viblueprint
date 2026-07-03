<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Policies;

use App\Domain\Blueprint\Models\System;
use App\Models\User;

final class SystemPolicy
{
    public function view(User $user, System $system): bool
    {
        return $system->blueprint->project->user_id === $user->id;
    }

    public function updateProgress(User $user, System $system): bool
    {
        return $system->blueprint->project->user_id === $user->id;
    }
}
