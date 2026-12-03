<?php

declare(strict_types=1);

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Database\Factories;

use App\Contracts\Factory;
use App\Models\Country;

/**
 * @extends Factory<Country>
 */
class CountryFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Country::class;

    /**
     * Define the model's default state.
     *
     * Codes are a digit plus a letter: ISO 3166 alpha-2 codes are letters
     * only, so these never collide with the seeded rows.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code'    => fake()->unique()->bothify('#?'),
            'name'    => fake()->country(),
            'enabled' => true,
        ];
    }
}
