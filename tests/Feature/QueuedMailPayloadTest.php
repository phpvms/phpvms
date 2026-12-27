<?php

declare(strict_types=1);

use App\Models\Pirep;
use App\Models\PirepComment;
use App\Models\SimBrief;
use App\Models\User;
use App\Notifications\Messages\PirepRejected;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;

function queuedRejection(): Pirep
{
    config(['queue.default' => 'database']);

    $user = User::factory()->create();
    $pirep = Pirep::factory()->create(['user_id' => $user->id]);
    SimBrief::factory()->create(['pirep_id' => $pirep->id, 'user_id' => $user->id, 'flight_id' => null]);
    PirepComment::create(['pirep_id' => $pirep->id, 'user_id' => $user->id, 'comment' => 'Hard landing']);

    $pirep = Pirep::with('simbrief', 'comments')->findOrFail($pirep->id);
    $pirep->simbrief->setRawAttributes(['acars_xml' => str_repeat('x', 470 * 1024)] + $pirep->simbrief->getAttributes());

    $user->notify(new PirepRejected($pirep));

    return $pirep;
}

test('a queued mail stores the model by id and still renders its relations', function (): void {
    $pirep = queuedRejection();

    expect(strlen((string) DB::table('jobs')->value('payload')))->toBeLessThan(10_000);

    Event::fake([MessageSent::class]);
    Artisan::call('queue:work', ['--once' => true]);

    Event::assertDispatched(MessageSent::class, fn (MessageSent $event): bool => str_contains((string) $event->message->getHtmlBody(), 'Hard landing')
        && str_contains((string) $event->message->getHtmlBody(), $pirep->id));
});

test('a mail for a deleted model is dropped and does not fail', function (): void {
    queuedRejection()->forceDelete();

    Event::fake([MessageSent::class]);
    Artisan::call('queue:work', ['--once' => true]);

    expect(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0)
        ->and(Event::dispatched(MessageSent::class))->toBeEmpty();
});
