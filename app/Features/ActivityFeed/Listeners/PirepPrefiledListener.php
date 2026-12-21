<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Listeners;

use App\Events\PirepPrefiled;
use App\Features\ActivityFeed\Actions\ForgetEntries;
use App\Features\ActivityFeed\Actions\RecordEntry;

/**
 * "Prefiled {flight} from X to Y".
 */
final readonly class PirepPrefiledListener
{
    public const string KEY = 'pirep.prefiled';

    public function __construct(private RecordEntry $record, private ForgetEntries $forget) {}

    public function handle(PirepPrefiled $event): void
    {
        // A restart reuses the in-progress PIREP: drop its old entries so the
        // new attempt shows as new.
        $this->forget->handle($event->pirep);
        $this->record->handle(self::KEY, $event->pirep, $event->pirep->user_id);
    }
}
