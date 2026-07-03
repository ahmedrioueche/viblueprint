<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Blueprint\Enums\BlueprintStatus;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Project\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Blueprint>
 */
class BlueprintFactory extends Factory
{
    protected $model = Blueprint::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'project_id' => Project::factory(),
            'version' => 1,
            'status' => BlueprintStatus::Completed,
            'status_message' => null,
            'generated_at' => now(),
        ];
    }

    public function processing(): static
    {
        return $this->state(fn (): array => [
            'status' => BlueprintStatus::Processing,
            'generated_at' => null,
        ]);
    }

    public function pending(): static
    {
        return $this->state(fn (): array => [
            'status' => BlueprintStatus::Pending,
            'generated_at' => null,
        ]);
    }

    public function failed(): static
    {
        return $this->state(fn (): array => [
            'status' => BlueprintStatus::Failed,
            'status_message' => 'Generation failed',
            'generated_at' => null,
        ]);
    }
}
