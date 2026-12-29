<?php

use App\Models\Airline;
use App\Models\Airport;
use App\Models\Invite;
use App\Models\User;
use App\Support\Timezonelist;

require_once __DIR__.'/Airside/Support.php';

beforeEach(function (): void {
    // Create a default user to prevent redirection to the installer
    User::factory()->create();

    updateSetting('general.disable_registrations', false);
    updateSetting('general.invite_only_registrations', false);
});

test('registration rejects an unknown home airport and keeps a real one selected', function (): void {
    useAirside();
    $this->withoutVite();
    $airport = Airport::factory()->create();

    $this->post('/register', ['home_airport_id' => 'NOPE'])->assertSessionHasErrors('home_airport_id');

    $this->post('/register', ['home_airport_id' => $airport->id, 'airline_id' => Airline::factory()->create()->id])
        ->assertSessionHasErrors('name')
        ->assertSessionDoesntHaveErrors('home_airport_id');

    $this->get('/register')
        ->assertViewHas('home_airport', ['value' => $airport->id, 'label' => $airport->description]);
});

test('plain timezone labels carry no HTML entities', function (): void {
    expect(Timezonelist::toArray()['America']['America/New_York'])
        ->toMatch('/^\(GMT\/UTC-0\d:00\) New York$/');
});

test('an invite for one address fills that address in and locks it', function (): void {
    useAirside();
    $this->withoutVite();
    updateSetting('general.invite_only_registrations', true);
    $invite = Invite::create(['email' => 'invited@phpvms.net', 'token' => 'abc', 'usage_limit' => 1]);

    $html = $this->get('/register?invite='.$invite->id.'&token=abc')->assertOk()->getContent();

    expect($html)->toMatch('/<input(?=[^>]*name="email")(?=[^>]*value="invited@phpvms\.net")(?=[^>]*readonly)[^>]*>/');
});
