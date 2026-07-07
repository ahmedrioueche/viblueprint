<?php

declare(strict_types=1);

namespace App\Domain\Share\Actions;

use App\Domain\Blueprint\Models\System;
use App\Domain\Share\Models\SystemComment;
use App\Models\User;

final class CreateSystemCommentAction
{
    public function __invoke(User $user, System $system, string $body): SystemComment
    {
        return SystemComment::query()->create([
            'system_id' => $system->id,
            'user_id' => $user->id,
            'body' => trim($body),
        ]);
    }
}
