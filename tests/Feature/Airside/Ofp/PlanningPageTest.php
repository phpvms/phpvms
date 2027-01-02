<?php

declare(strict_types=1);

require_once __DIR__.'/Support.php';

use App\Enums\AircraftStatus;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Bid;
use App\Models\Flight;
use App\Models\SimBriefAttempt;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\SimBriefPlanningService;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Validation\ValidationException;

/**
 * 7.6: the OFP planning page under airside renders Blade with the SPA props.
 */
beforeEach(function (): void {
    $this->fixture = airsideOfpFixture();
    $this->withoutVite();
});

it('creates no attempt while no aircraft is chosen', function (): void {
    $flight = $this->fixture['flight'];

    $this->actingAs($this->fixture['user'])
        ->get('/ofp/planning?flight_id='.$flight->id)
        ->assertOk();

    expect(SimBriefAttempt::query()->count())->toBe(0);
});

it('creates an attempt and hands the island its data once an aircraft is chosen', function (): void {
    $flight = $this->fixture['flight'];
    $aircraft = $this->fixture['aircraft'];

    $response = $this->actingAs($this->fixture['user'])
        ->get('/ofp/planning?flight_id='.$flight->id.'&aircraft_id='.$aircraft->id)
        ->assertOk();

    $attempt = SimBriefAttempt::query()->where('user_id', $this->fixture['user']->id)->firstOrFail();

    // The island reads its data from a JSON script: the attempt, both endpoints and the provider fields.
    preg_match('/<script type="application\/json">(.*?)<\/script>/s', $response->getContent(), $match);
    $data = json_decode($match[1], true, flags: JSON_THROW_ON_ERROR);

    expect($data['staticId'])->toBe($attempt->static_id)
        ->and($data['apiCodeUrl'])->toBe(route('frontend.ofp.attempt.api-code', $attempt->static_id))
        ->and($data['pollUrl'])->toBe(route('frontend.ofp.attempt.poll', $attempt->static_id))
        ->and($data['providerFields']['orig'])->toBe($this->fixture['departure']->id)
        ->and($data['providerFields']['reg'])->toBe($aircraft->registration);
});

it('sends a pilot with an existing briefing to it', function (): void {
    $briefing = airsideBriefing($this->fixture);

    $this->actingAs($this->fixture['user'])
        ->get('/ofp/planning?flight_id='.$this->fixture['flight']->id)
        ->assertRedirect(route('frontend.ofp.briefing', $briefing->id));
});

it('refuses to plan an aircraft with no SimBrief type', function (): void {
    $this->fixture['subfleet']->update(['simbrief_type' => null]);
    $this->fixture['aircraft']->update(['icao' => '']);

    $this->actingAs($this->fixture['user'])
        ->get('/ofp/planning?flight_id='.$this->fixture['flight']->id.'&aircraft_id='.$this->fixture['aircraft']->id)
        ->assertOk()
        ->assertSee(__(SimBriefPlanningService::MISSING_TYPE));

    expect(SimBriefAttempt::query()->count())->toBe(0);
});

it('refuses the seven SimBrief form for an aircraft with no SimBrief type', function (): void {
    updateSetting('general.theme', 'seven');
    Theme::set('seven');
    $this->fixture['user']->update(['simbrief_username' => 'pilot']);
    $this->fixture['subfleet']->update(['simbrief_type' => null]);
    $this->fixture['aircraft']->update(['icao' => '']);

    $this->actingAs($this->fixture['user'])
        ->get(route('frontend.simbrief.generate', ['flight_id' => $this->fixture['flight']->id, 'aircraft_id' => $this->fixture['aircraft']->id]))
        ->assertRedirect(route('frontend.flights.index'));

    expect(session('flash_notification')->first()->message)->toBe(__(SimBriefPlanningService::MISSING_TYPE));
});

it('renders the Go to briefing link to the briefing the completed attempt creates', function (): void {
    $response = $this->actingAs($this->fixture['user'])
        ->get('/ofp/planning?flight_id='.$this->fixture['flight']->id.'&aircraft_id='.$this->fixture['aircraft']->id)
        ->assertOk();

    // The attempt's static id becomes the OFP's id, so the link is known before SimBrief runs.
    $staticId = SimBriefAttempt::query()->where('user_id', $this->fixture['user']->id)->sole()->static_id;

    $response->assertSeeInOrder(['href="'.route('frontend.ofp.briefing', $staticId).'"', 'data-role="briefing"', __('airside.ofp.go_to_briefing')], false);
});

/**
 * The flight's list drops the fixture's aircraft for another subfleet.
 */
function dropAircraftFromList(array $fixture): void
{
    $fixture['flight']->subfleets()->sync([Subfleet::factory()->create(['airline_id' => $fixture['subfleet']->airline_id])->id]);
}

it("plans the aircraft of the pilot's bid after the list drops it", function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = $this->fixture;
    dropAircraftFromList($this->fixture);
    $planning = app(SimBriefPlanningService::class);

    // Another pilot's bid, and the pilot's own on another flight, do not count.
    Bid::factory()->create(['user_id' => User::factory()->create()->id, 'flight_id' => $flight->id, 'aircraft_id' => $aircraft->id]);
    Bid::factory()->create(['user_id' => $user->id, 'flight_id' => Flight::factory()->create()->id, 'aircraft_id' => $aircraft->id]);
    expect(fn () => $planning->begin($user, $flight, $aircraft->id))->toThrow(ValidationException::class);

    Bid::factory()->create(['user_id' => $user->id, 'flight_id' => $flight->id, 'aircraft_id' => $aircraft->id]);
    expect($planning->begin($user, $flight)->aircraft_id)->toBe($aircraft->id);
});

it('still refuses the booked aircraft for any other reason', function (Closure $refuse): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = $this->fixture;
    dropAircraftFromList($this->fixture);
    Bid::factory()->create(['user_id' => $user->id, 'flight_id' => $flight->id, 'aircraft_id' => $aircraft->id]);
    $refuse($aircraft);

    expect(fn () => app(SimBriefPlanningService::class)->begin($user, $flight))->toThrow(ValidationException::class);
})->with([
    'its status'          => [fn (Aircraft $aircraft): bool => $aircraft->update(['status' => AircraftStatus::MAINTENANCE])],
    'a deleted subfleet'  => [fn (Aircraft $aircraft): ?bool => $aircraft->subfleet->delete()],
    "the pilot's rank"    => [fn () => updateSetting('operations.restrict_aircraft_to_rank', true)],
    "the pilot's ratings" => [fn () => updateSetting('operations.restrict_aircraft_to_typerating', true)],
    'another airport'     => [function (Aircraft $aircraft): void {
        updateSetting('operations.only_aircraft_at_dpt_airport', true);
        $aircraft->update(['airport_id' => Airport::factory()->create()->id]);
    }],
]);

it('opens the seven SimBrief form for the booked aircraft after the list drops it', function (): void {
    ['user' => $user, 'flight' => $flight, 'aircraft' => $aircraft] = $this->fixture;
    updateSetting('general.theme', 'seven');
    Theme::set('seven');
    $user->update(['simbrief_username' => 'pilot']);
    dropAircraftFromList($this->fixture);
    Bid::factory()->create(['user_id' => $user->id, 'flight_id' => $flight->id, 'aircraft_id' => $aircraft->id]);

    $this->actingAs($user)
        ->get(route('frontend.simbrief.generate', ['flight_id' => $flight->id]))
        ->assertOk()
        ->assertViewIs('flights.simbrief_form');
});
