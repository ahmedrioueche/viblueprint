<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\Blueprint\Enums\SystemCategory;
use App\Domain\Blueprint\Models\Blueprint;
use App\Domain\Blueprint\Models\System;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<System>
 */
class SystemFactory extends Factory
{
    protected $model = System::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = fake()->unique()->slug(2);

        return [
            'blueprint_id' => Blueprint::factory(),
            'slug' => $slug,
            'name' => ucwords(str_replace('-', ' ', $slug)),
            'category' => SystemCategory::Backend,
            'position_x' => fake()->randomFloat(1, 0, 400),
            'position_y' => fake()->randomFloat(1, 0, 400),
            'what' => fake()->sentence(),
            'why' => fake()->paragraph(),
            'when' => fake()->paragraph(),
            'connections' => fake()->paragraph(),
            'implementation' => fake()->paragraph(),
            'sort_order' => fake()->numberBetween(1, 100),
        ];
    }
}
