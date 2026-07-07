<?php

declare(strict_types=1);

namespace App\Domain\Billing\Services;

use App\Domain\Billing\Exceptions\PlanLimitExceededException;
use App\Domain\Project\Models\Project;
use App\Models\User;

final class PlanService
{
    public function currentPlan(User $user): string
    {
        $subscription = $user->subscription;

        if ($subscription === null || $subscription->status !== 'active') {
            return (string) config('plans.default', 'free');
        }

        return $subscription->plan;
    }

    /**
     * @return array<string, mixed>
     */
    public function planConfig(User $user): array
    {
        $plan = $this->currentPlan($user);

        return (array) config('plans.catalog.'.$plan, config('plans.catalog.free'));
    }

    public function assertCanCreateProject(User $user): void
    {
        $config = $this->planConfig($user);
        $maxProjects = $config['max_projects'] ?? null;

        if ($maxProjects === null) {
            return;
        }

        $count = Project::query()->where('user_id', $user->id)->count();

        if ($count >= $maxProjects) {
            throw new PlanLimitExceededException(
                __('errors.plan_project_limit', ['limit' => $maxProjects]),
                'PLAN_PROJECT_LIMIT',
            );
        }
    }

    public function assertCanExport(User $user, string $format): void
    {
        $allowed = $this->planConfig($user)['export_formats'] ?? ['markdown'];

        if (! in_array($format, $allowed, true)) {
            throw new PlanLimitExceededException(
                __('errors.plan_export_format'),
                'PLAN_EXPORT_FORMAT',
            );
        }
    }

    public function assertFeature(User $user, string $feature): void
    {
        if (! ($this->planConfig($user)[$feature] ?? false)) {
            throw new PlanLimitExceededException(
                __('errors.plan_feature_locked', ['feature' => $feature]),
                'PLAN_FEATURE_LOCKED',
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function summary(User $user): array
    {
        $plan = $this->currentPlan($user);
        $config = $this->planConfig($user);
        $projectCount = Project::query()->where('user_id', $user->id)->count();
        $maxProjects = $config['max_projects'] ?? null;

        return [
            'plan' => $plan,
            'label' => $config['label'] ?? ucfirst($plan),
            'status' => $user->subscription?->status ?? 'active',
            'usage' => [
                'projects' => $projectCount,
                'projectsLimit' => $maxProjects,
            ],
            'features' => [
                'exportFormats' => $config['export_formats'] ?? ['markdown'],
                'githubSync' => (bool) ($config['github_sync'] ?? false),
                'shareLinks' => (bool) ($config['share_links'] ?? false),
                'architectureReview' => (bool) ($config['architecture_review'] ?? false),
            ],
            'pricing' => [
                'monthlyCents' => $config['price_monthly_cents'] ?? 0,
            ],
        ];
    }
}
