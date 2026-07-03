<?php

declare(strict_types=1);

namespace App\Domain\Prompt\Policies;

use App\Domain\Prompt\Models\GeneratedPrompt;
use App\Models\User;

final class GeneratedPromptPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function view(User $user, GeneratedPrompt $prompt): bool
    {
        return $prompt->user_id === $user->id;
    }
}
