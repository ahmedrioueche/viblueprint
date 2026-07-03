<?php

declare(strict_types=1);

namespace App\Domain\Blueprint\Policies;

use App\Domain\Blueprint\Models\Blueprint;
use App\Models\User;

final class BlueprintPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Blueprint $blueprint): bool
    {
        return $blueprint->project->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return true;
    }
}
