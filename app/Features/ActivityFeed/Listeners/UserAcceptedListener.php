<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Events\UserAccepted;
use App\Features\ActivityFeed\Actions\RecordEntry;

/**
 * "Joined": the pilot was accepted, by an admin or at registration with
 * auto-accept on.
 */
final readonly class UserAcceptedListener
{
    public const string KEY = 'pilot.joined';

    public function __construct(private RecordEntry $record) {}

    public function handle(UserAccepted $event): void
    {
        $this->record->handle(self::KEY, $event->user, $event->user->id);
    }
}
