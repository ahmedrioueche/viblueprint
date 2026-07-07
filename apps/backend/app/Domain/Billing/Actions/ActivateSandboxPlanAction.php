<?php

declare(strict_types=1);

namespace App\Domain\Billing\Actions;

use App\Domain\Billing\Models\Subscription;
use App\Models\User;

final class ActivateSandboxPlanAction
{
    public function __invoke(User $user, string $plan): Subscription
    {
        if (! app()->environment('local', 'testing')) {
            abort(403);
        }

        return Subscription::query()->updateOrCreate(
            ['user_id' => $user->id],
            [
                'plan' => $plan,
                'status' => 'active',
                'current_period_end' => now()->addMonth(),
            ],
        );
    }
}
