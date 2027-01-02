<?php

declare(strict_types=1);

require_once __DIR__.'/Support.php';

use App\Cron\Hourly\RemoveExpiredLiveFlights;
use App\Enums\PirepState;
use App\Events\CronHourly;
use App\Features\AircraftHolds\Exceptions\AircraftAlreadyHeld;
use App\Features\Hooks\Facades\Hooks;
use App\Features\Hooks\Fill;
use App\Features\Ofp\Livewire\BriefingActions;
use App\Hooks\Slots\SlotBriefingActions;
use App\Models\Aircraft;
use App\Models\Pirep;
use App\Models\SimBrief;
use App\Models\User;
use App\Services\PirepService;
use App\Services\SimBriefService;
use Illuminate\Support\Facades\View;
use Livewire\Livewire;

final class BriefingSlotProbe
{
    public function handle(SlotBriefingActions $hook): void
    {
        $hook->add(Fill::view('ofpslot::ofp-slot-'.getmypid(), ['flight' => $hook->flight, 'aircraft' => $hook->aircraft, 'briefing' => $hook->briefing]));
    }
}

/**
 * 7.6: the OFP briefing page and its actions.
 */
beforeEach(function (): void {
    $this->fixture = airsideOfpFixture();
    $this->briefing = airsideBriefing($this->fixture);
    $this->withoutVite();
});

it('is a 404 for another pilot', function (): void {
    $other = User::factory()->create();

    $this->actingAs($other)
        ->get(route('frontend.ofp.briefing', $this->briefing->id))
        ->assertNotFound();
});

it('renders the fills of the briefing actions hook with the briefing values', function (): void {
    file_put_contents(
        sys_get_temp_dir().'/ofp-slot-'.getmypid().'.blade.php',
        '<span id="slot-probe">{{ $flight->summary->callsign }}|{{ $aircraft->registration }}|{{ $briefing->id }}</span>',
    );
    View::addNamespace('ofpslot', sys_get_temp_dir());
    Hooks::listen(SlotBriefingActions::class, BriefingSlotProbe::class);

    $this->actingAs($this->fixture['user'])
        ->get(route('frontend.ofp.briefing', $this->briefing->id))
        ->assertOk()
        ->assertSee('<span id="slot-probe">'.$this->fixture['flight']->ident.'|'.$this->fixture['aircraft']->registration.'|'.$this->briefing->id.'</span>', false);

    @unlink(sys_get_temp_dir().'/ofp-slot-'.getmypid().'.blade.php');
});

it('shows the separator only when a fill is added to the briefing actions hook', function (): void {
    $component = fn () => Livewire::actingAs($this->fixture['user'])->test(BriefingActions::class, ['briefingId' => (string) $this->briefing->id]);

    $component()->assertDontSeeHtml('<hr');

    Hooks::listen(SlotBriefingActions::class, BriefingSlotProbe::class);
    file_put_contents(sys_get_temp_dir().'/ofp-slot-'.getmypid().'.blade.php', '<span id="slot-probe"></span>');
    View::addNamespace('ofpslot', sys_get_temp_dir());

    $component()->assertSeeHtml('<hr');

    @unlink(sys_get_temp_dir().'/ofp-slot-'.getmypid().'.blade.php');
});

it('regenerates: drops the briefing and goes back to planning for the same aircraft', function (): void {
    Livewire::actingAs($this->fixture['user'])
        ->test(BriefingActions::class, ['briefingId' => (string) $this->briefing->id])
        ->call('regenerate')
        ->assertRedirect(route('frontend.ofp.planning', [
            'flight_id'   => $this->fixture['flight']->id,
            'aircraft_id' => $this->fixture['aircraft']->id,
        ]));

    expect(SimBrief::query()->find($this->briefing->id))->toBeNull();
});

it('cancels: drops the unused briefing and goes to the flight', function (): void {
    Livewire::actingAs($this->fixture['user'])
        ->test(BriefingActions::class, ['briefingId' => (string) $this->briefing->id])
        ->call('cancel')
        ->assertRedirect(route('frontend.flights.show', $this->fixture['flight']->id));

    expect(SimBrief::query()->find($this->briefing->id))->toBeNull();
});

it('refuses to cancel or regenerate a briefing that is attached to a PIREP', function (): void {
    $pirep = Pirep::factory()->create(['user_id' => $this->fixture['user']->id]);
    $this->briefing->update(['pirep_id' => $pirep->id]);

    Livewire::actingAs($this->fixture['user'])
        ->test(BriefingActions::class, ['briefingId' => (string) $this->briefing->id])
        ->call('cancel')
        ->assertNoRedirect()
        ->assertSet('failure', 'A briefing attached to a PIREP cannot be cancelled.')
        ->call('regenerate')
        ->assertNoRedirect()
        ->assertSet('failure', 'A briefing attached to a PIREP cannot be regenerated.');

    expect(SimBrief::query()->find($this->briefing->id))->not->toBeNull();
});

it('does not let another pilot act on a briefing', function (): void {
    $other = User::factory()->create();

    Livewire::actingAs($other)
        ->test(BriefingActions::class, ['briefingId' => (string) $this->briefing->id])
        ->assertNotFound();
});

it('keeps the editor open with a message while SimBrief has not published the edit', function (): void {
    $this->mock(SimBriefService::class)->shouldReceive('downloadOfp')->once()->andReturnNull();

    Livewire::actingAs($this->fixture['user'])
        ->test(BriefingActions::class, ['briefingId' => (string) $this->briefing->id])
        ->call('syncEdited')
        ->assertReturned(false)
        ->assertNoRedirect()
        ->assertSet('failure', 'The updated OFP could not be retrieved yet. Keep editing or try again shortly.');
});

it('says who holds the aircraft when the edited OFP is refused', function (): void {
    $aircraft = Aircraft::factory()->create();
    $this->mock(SimBriefService::class)->shouldReceive('downloadOfp')->once()
        ->andThrow(new AircraftAlreadyHeld($aircraft, 'This aircraft is held by Trip #12'));

    Livewire::actingAs($this->fixture['user'])
        ->test(BriefingActions::class, ['briefingId' => (string) $this->briefing->id])
        ->call('syncEdited')
        ->assertReturned(false)
        ->assertNoRedirect()
        ->assertSet('failure', 'This aircraft is held by Trip #12');
});

it('answers the edit sync with the holder when the edited OFP is refused', function (): void {
    $aircraft = Aircraft::factory()->create();
    $this->mock(SimBriefService::class)->shouldReceive('downloadOfp')->once()
        ->andThrow(new AircraftAlreadyHeld($aircraft, 'This aircraft is held by Trip #12'));

    $this->actingAs($this->fixture['user'])
        ->postJson(route('frontend.ofp.briefing.edit-sync', $this->briefing->id))
        ->assertStatus(409)
        ->assertJsonPath('type', 'aircraft-held')
        ->assertJsonPath('message', 'This aircraft is held by Trip #12');
});

it('reloads the briefing once the edited OFP is ready', function (): void {
    $this->mock(SimBriefService::class)->shouldReceive('downloadOfp')->once()->andReturn($this->briefing);

    Livewire::actingAs($this->fixture['user'])
        ->test(BriefingActions::class, ['briefingId' => (string) $this->briefing->id])
        ->call('syncEdited')
        ->assertReturned(true)
        ->assertRedirect(route('frontend.ofp.briefing', $this->briefing->id));
});

it('lets the pilot plan again after cancelling the PIREP', function (): void {
    $pirep = Pirep::factory()->create(['user_id' => $this->fixture['user']->id, 'state' => PirepState::IN_PROGRESS]);
    $this->briefing->update(['pirep_id' => $pirep->id]);

    app(PirepService::class)->cancel($pirep);

    Livewire::actingAs($this->fixture['user'])
        ->test(BriefingActions::class, ['briefingId' => (string) $this->briefing->id])
        ->call('regenerate')
        ->assertRedirect();

    expect(SimBrief::find($this->briefing->id))->toBeNull();
});

it('releases the plan of a live flight that expires', function (): void {
    updateSetting('pireps.tombstone_time', 1);
    $pirep = Pirep::factory()->create(['user_id' => $this->fixture['user']->id, 'state' => PirepState::IN_PROGRESS, 'updated_at' => now()->subHours(2)]);
    $this->briefing->update(['pirep_id' => $pirep->id]);

    app(RemoveExpiredLiveFlights::class)->handle(new CronHourly());

    expect($this->briefing->refresh()->pirep_id)->toBeNull();
});
