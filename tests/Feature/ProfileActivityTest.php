<?php

declare(strict_types=1);

use App\Enums\PirepState;
use App\Http\Controllers\Frontend\FeedController;
use App\Http\Data\ActivityEventData;
use App\Models\Pirep;
use App\Models\User;

it("lists only the pilot's own accepted flights, newest first, then the day they joined", function (): void {
    $pilot = User::factory()->create(['created_at' => '2025-12-01 00:00:00']);
    $other = User::factory()->create();

    $older = Pirep::factory()->create(['user_id' => $pilot->id, 'state' => PirepState::ACCEPTED, 'submitted_at' => '2026-01-01 00:00:00']);
    $newer = Pirep::factory()->create(['user_id' => $pilot->id, 'state' => PirepState::ACCEPTED, 'submitted_at' => '2026-02-01 00:00:00']);
    Pirep::factory()->create(['user_id' => $pilot->id, 'state' => PirepState::REJECTED, 'submitted_at' => '2026-03-01 00:00:00']);
    Pirep::factory()->create(['user_id' => $other->id, 'state' => PirepState::ACCEPTED, 'submitted_at' => '2026-03-01 00:00:00']);

    $events = app(FeedController::class)->forUser($pilot);

    expect(array_map(fn (ActivityEventData $event): string => $event->id, $events))->toBe(['pirep:'.$newer->id, 'pirep:'.$older->id, 'pilot:'.$pilot->id])
        ->and($events[0]->title)->toBe('Filed '.$newer->ident)
        ->and($events[2]->title)->toBe('Joined');
});
