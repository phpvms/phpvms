<?php

declare(strict_types=1);

use App\Enums\PirepState;
use App\Events\PirepFiled;
use App\Features\Pireps\Actions\FlagPirepForReview;
use App\Filament\Resources\Pireps\Pages\ListPireps;
use App\Filament\Resources\Pireps\Pages\ViewPirep;
use App\Models\Pirep;
use App\Models\PirepEvent;
use App\Services\Pirep\EventClassifier;
use App\Services\PirepService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Facades\Event;
use Livewire\Livewire;

it('keeps a flagged PIREP pending unless the setting allows it', function (bool $flag, bool $setting, PirepState $expected): void {
    updateSetting('pireps.auto_accept_flagged', $setting);
    $pirep = createPirep(['auto_accept_pireps' => true]);
    $pirep->save();

    if ($flag) {
        Event::listen(PirepFiled::class, fn (PirepFiled $event) => app(FlagPirepForReview::class)->handle($event->pirep, 'Hard landing'));
    }

    app(PirepService::class)->submit($pirep);

    expect($pirep->refresh()->state)->toBe($expected)
        ->and($pirep->needs_review)->toBe($flag);
})->with([
    'flagged, setting off' => [true, false, PirepState::PENDING],
    'flagged, setting on'  => [true, true, PirepState::ACCEPTED],
    'not flagged'          => [false, false, PirepState::ACCEPTED],
]);

it('clears the flag on manual acceptance and does not let it come back', function (): void {
    $service = app(PirepService::class);
    $pirep = createPirep(pirep_attrs: ['state' => PirepState::PENDING]);
    $pirep->save();
    PirepEvent::create(['pirep_id' => $pirep->id, 'log' => 'Overspeed', ...EventClassifier::classify('Overspeed')]);

    // The admin's copy is loaded before the flag arrives
    $stale = Pirep::find($pirep->id);
    expect(app(FlagPirepForReview::class)->handle($pirep, 'Overspeed'))->toBeTrue();

    $service->changeState($stale, PirepState::ACCEPTED);

    expect(app(FlagPirepForReview::class)->handle($pirep->refresh(), 'Redelivered'))->toBeFalse()
        ->and($pirep->refresh()->needs_review)->toBeFalse()
        ->and($pirep->review_reason)->toBe('Overspeed')
        ->and(PirepEvent::where('pirep_id', $pirep->id)->where('log', 'Overspeed')->exists())->toBeTrue();
});

it('clears the flag on manual rejection with a copy older than the flag', function (): void {
    $service = app(PirepService::class);
    $pirep = createPirep(pirep_attrs: ['state' => PirepState::PENDING]);
    $pirep->save();

    $stale = Pirep::find($pirep->id);
    app(FlagPirepForReview::class)->handle($pirep, 'Overspeed');
    $service->changeState($stale, PirepState::REJECTED);

    expect($pirep->refresh()->needs_review)->toBeFalse()
        ->and($pirep->review_reason)->toBe('Overspeed');
});

it('clears the flag of an accepted PIREP from its admin page', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    $pirep = Pirep::factory()->create(['state' => PirepState::PENDING]);
    app(FlagPirepForReview::class)->handle($pirep, 'Overspeed');
    // Accepted automatically with the setting on: still flagged
    $pirep->update(['state' => PirepState::ACCEPTED]);

    Livewire::test(ViewPirep::class, ['record' => $pirep->id])
        ->callAction('clearFlag')
        ->assertDontSee('Clear flag');

    expect($pirep->refresh()->needs_review)->toBeFalse()
        ->and($pirep->state)->toBe(PirepState::ACCEPTED)
        ->and($pirep->review_reason)->toBe('Overspeed');
});

it('does not let a pilot set or read the flag through the API', function (): void {
    $pirep = createPirep(pirep_attrs: ['state' => PirepState::IN_PROGRESS]);
    $pirep->save();
    apiAs($pirep->user);

    $data = $this->put('/api/pireps/'.$pirep->id, ['needs_review' => true, 'review_reason' => 'mine'])
        ->assertOk()
        ->json('data');

    expect($data)->not->toHaveKeys(['needs_review'])
        ->and($data)->not->toHaveKeys(['review_reason'])
        ->and($pirep->refresh()->needs_review)->toBeFalse()
        ->and($pirep->review_reason)->toBeNull();
});

it('shows the escaped reason in the admin list', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    $pirep = Pirep::factory()->create(['state' => PirepState::PENDING]);
    app(FlagPirepForReview::class)->handle($pirep, '<b>Overspeed</b>');

    Livewire::test(ListPireps::class)
        ->assertSee('Flagged: Overspeed')
        ->assertDontSee('<b>Overspeed</b>', false);
});
