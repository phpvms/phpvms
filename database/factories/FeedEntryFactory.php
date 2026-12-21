<?php

declare(strict_types=1);

/** @noinspection PhpIllegalPsrClassPathInspection */

namespace Database\Factories;

use App\Contracts\Factory;
use App\Features\ActivityFeed\Models\FeedEntry;
use App\Models\User;

/**
 * @extends Factory<FeedEntry>
 */
class FeedEntryFactory extends Factory
{
    protected $model = FeedEntry::class;

    /**
     * A "pilot joined" entry: the user is both the actor and the subject.
     */
    public function definition(): array
    {
        return [
            'listener'     => 'pilot.joined',
            'user_id'      => User::factory(),
            'subject_type' => 'user',
            'subject_id'   => fn (array $attributes): string => (string) $attributes['user_id'],
            'data'         => null,
        ];
    }
}
