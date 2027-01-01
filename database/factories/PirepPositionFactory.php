<?php

declare(strict_types=1);

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Database\Factories;

use App\Contracts\Factory;
use App\Enums\PirepPhase;
use App\Models\Pirep;
use App\Models\PirepPosition;

/**
 * @extends Factory<PirepPosition>
 */
class PirepPositionFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = PirepPosition::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $pirep = Pirep::factory();

        return [
            'pirep_id'     => $pirep,
            'user_id'      => fn (array $attrs): int => Pirep::find($attrs['pirep_id'])->user_id,
            'phase'        => PirepPhase::ENROUTE->value,
            'lat'          => fake()->randomFloat(5, -90, 90),
            'lon'          => fake()->randomFloat(5, -180, 180),
            'heading'      => fake()->numberBetween(0, 359),
            'distance'     => fake()->randomFloat(2, 0, 3000),
            'altitude_agl' => fake()->numberBetween(0, 38000),
            'altitude_msl' => fake()->numberBetween(0, 38000),
            'vs'           => fake()->numberBetween(-3000, 3000),
            'gs'           => fake()->numberBetween(0, 550),
            'ias'          => fake()->numberBetween(0, 350),
            'flight_time'  => fake()->numberBetween(0, 600),
            'fuel_used'    => fake()->randomFloat(2, 0, 20000),
        ];
    }
}
