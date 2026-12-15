<?php

declare(strict_types=1);

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Database\Factories;

use App\Contracts\Factory;
use App\Models\News;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * @extends Factory<News>
 */
class NewsFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<News>
     */
    protected $model = News::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id'      => fn () => User::factory()->create()->id,
            'subject'      => fake()->sentence(),
            'body'         => fake()->text(),
            'public'       => true,
            'published_at' => now(),
        ];
    }

    /**
     * A published item that only signed-in visitors see.
     */
    public function private(): static
    {
        return $this->state(fn (): array => ['public' => false]);
    }

    /**
     * An unpublished draft: no published_at at all.
     */
    public function draft(): static
    {
        return $this->state(fn (): array => ['published_at' => null]);
    }

    /**
     * Published, but not visible until a future time.
     */
    public function scheduled(?Carbon $at = null): static
    {
        return $this->state(fn (): array => ['published_at' => $at ?? now()->addDay()]);
    }
}
