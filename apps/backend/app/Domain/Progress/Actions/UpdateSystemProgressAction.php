<?php

declare(strict_types=1);

namespace App\Domain\Progress\Actions;

use App\Domain\Blueprint\Models\System;
use App\Domain\Progress\Enums\SystemProgressStatus;
use App\Domain\Progress\Models\SystemProgress;
use App\Models\User;

/**
 * Updates or creates implementation progress for a system.
 */
final class UpdateSystemProgressAction
{
    public function __invoke(User $user, System $system, SystemProgressStatus $status, ?string $notes = null): SystemProgress
    {
        return SystemProgress::query()->updateOrCreate(
            ['system_id' => $system->id],
            [
                'user_id' => $user->id,
                'status' => $status,
                'notes' => $notes,
                'updated_at' => now(),
            ],
        );
    }
}
