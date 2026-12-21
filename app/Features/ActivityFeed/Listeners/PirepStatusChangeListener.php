<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Enums\PirepPhase;
use App\Events\PirepStatusChange;
use App\Features\ActivityFeed\Actions\RecordEntry;

/**
 * "Started flight {flight}" on boarding and "Flight ended" on arrival. The feed
 * tracks phases only, never the PIREP state. The event fires on every phase
 * change, so every other phase returns at once.
 */
final readonly class PirepStatusChangeListener
{
    public const string STARTED = 'pirep.started';

    public const string ARRIVED = 'pirep.arrived';

    public function __construct(private RecordEntry $record) {}

    public function handle(PirepStatusChange $event): void
    {
        $key = match ($event->pirep->status) {
            PirepPhase::BOARDING => self::STARTED,
            PirepPhase::ARRIVED  => self::ARRIVED,
            default              => null,
        };

        if ($key !== null) {
            $this->record->handle($key, $event->pirep, $event->pirep->user_id);
        }
    }
}
