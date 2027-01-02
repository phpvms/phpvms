<?php

declare(strict_types=1);

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Database\Factories;

use App\Contracts\Factory;
use App\Models\FleetGroup;

/**
 * @extends Factory<FleetGroup>
 */
class FleetGroupFactory extends Factory
{
    protected $model = FleetGroup::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name'        => fake()->unique()->words(3, true),
            'description' => fake()->optional()->sentence(),
        ];
    }
}
