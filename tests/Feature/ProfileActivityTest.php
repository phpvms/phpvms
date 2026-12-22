<?php

declare(strict_types=1);

use App\Enums\PirepPhase;
use App\Features\ActivityFeed\Queries\Feed;
use App\Http\Data\ActivityEventData;
use App\Models\Pirep;
use App\Models\User;

it("lists only the pilot's own flight phases, newest first", function (): void {
    $pilot = User::factory()->create();
    $pirep = Pirep::factory()->create(['user_id' => $pilot->id, 'status' => PirepPhase::SCHEDULED]);
    Pirep::factory()->create(['status' => PirepPhase::SCHEDULED])->update(['status' => PirepPhase::BOARDING]);

    $this->travel(1)->minutes();
    $pirep->update(['status' => PirepPhase::BOARDING]);
    $this->travel(1)->minutes();
    $pirep->update(['status' => PirepPhase::ARRIVED]);

    $events = app(Feed::class)->forUser($pilot, $pilot);

    expect(array_map(fn (ActivityEventData $e): string => $e->type, $events))->toBe(['pirep.arrived', 'pirep.started'])
        ->and($events[0]->title)->toBe('Completed '.$pirep->ident)
        ->and($events[0]->targetUrl)->toBe(route('frontend.pireps.show', $pirep->id));
});
