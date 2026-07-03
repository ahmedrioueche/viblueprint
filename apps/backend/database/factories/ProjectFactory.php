<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Project\Enums\BackendStack;
use App\Domain\Project\Enums\DatabaseStack;
use App\Domain\Project\Enums\FrontendStack;
use App\Domain\Project\Enums\ProjectStatus;
use App\Domain\Project\Models\Project;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    protected $model = Project::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'status' => ProjectStatus::Active,
            'name' => fake()->sentence(3),
            'description' => fake()->paragraph(),
            'frontend_stack' => FrontendStack::Vue,
            'backend_stack' => BackendStack::Laravel,
            'database_stack' => DatabaseStack::Postgresql,
            'optional_features' => ['authentication', 'notifications'],
        ];
    }

    public function draft(): static
    {
        return $this->state(fn (): array => [
            'status' => ProjectStatus::Draft,
            'description' => null,
            'frontend_stack' => null,
            'backend_stack' => null,
            'database_stack' => null,
            'optional_features' => null,
        ]);
    }
}
