<?php

declare(strict_types=1);

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Database\Factories;

use App\Contracts\Factory;
use App\Models\Acars;
use DateTime;

/**
 * @extends Factory<Acars>
 */
class AcarsFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Acars::class;

    /**
     * @return array <string, mixed>
     */
    public function definition(): array
    {
        return [
            'id'       => null,
            'pirep_id' => null,
            'log'      => fake()->text(100),
            // 5 decimals, as the columns store: a 6th gets rounded on save, and a
            // test comparing rounded values then fails at random.
            'lat'          => fake()->randomFloat(5, -90, 90),
            'lon'          => fake()->randomFloat(5, -180, 180),
            'distance'     => fake()->numberBetween(0, 6000),
            'heading'      => fake()->numberBetween(0, 359),
            'altitude_agl' => fake()->numberBetween(20, 400),
            'altitude_msl' => fake()->numberBetween(20, 400),
            'vs'           => fake()->numberBetween(-5000, 5000),
            'gs'           => fake()->numberBetween(300, 500),
            'transponder'  => fake()->numberBetween(200, 9999),
            'autopilot'    => fake()->text(10),
            'fuel'         => fake()->randomFloat(2, 100, 1000),
            'fuel_flow'    => fake()->randomFloat(2, 100, 1000),
            'sim_time'     => fake()->dateTime('now', 'UTC')->format(DateTime::ATOM),
        ];
    }
}
