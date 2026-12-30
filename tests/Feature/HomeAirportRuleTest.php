<?php

declare(strict_types=1);

use App\Models\Airline;
use App\Models\Airport;
use App\Models\User;

beforeEach(function (): void {
    [$this->mine, $this->other] = Airline::factory()->count(2)->create();
    $this->own = Airport::factory()->create(['hub' => true]);
    $this->own->airlines()->attach($this->mine->id);
    $this->foreign = Airport::factory()->create(['hub' => true]);
    $this->foreign->airlines()->attach($this->other->id);
    $this->plain = Airport::factory()->create(['hub' => false]);
    $this->pilot = User::factory()->create(['airline_id' => $this->mine->id, 'home_airport_id' => $this->own->id]);
    updateSetting('operations.home_hubs_only', true);
    updateSetting('general.disable_registrations', false);
    updateSetting('general.invite_only_registrations', false);
});

it('checks the home airport on registration', function (): void {
    $post = fn (Airport $home) => $this->post('/register', ['airline_id' => $this->mine->id, 'home_airport_id' => $home->id]);

    $post($this->foreign)->assertSessionHasErrors(['home_airport_id' => __('airports.hub_not_available')]);
    $post($this->plain)->assertSessionHasErrors('home_airport_id');
    $post($this->own)->assertSessionDoesntHaveErrors('home_airport_id');

    updateSetting('operations.home_hubs_only', false);
    $post($this->foreign)->assertSessionDoesntHaveErrors('home_airport_id');
});

it('refuses an airline that is not a plain value', function (): void {
    $this->post('/register', ['airline_id' => ['x'], 'home_airport_id' => $this->own->id])
        ->assertSessionHasErrors('home_airport_id');
});

it('checks a changed airline or home on the profile route', function (): void {
    $put = fn (array $input) => $this->actingAs($this->pilot)->put(route('frontend.profile.update', $this->pilot), [
        'name' => 'Ada', 'email' => $this->pilot->email, 'airline_id' => $this->mine->id, ...$input,
    ]);

    $put(['home_airport_id' => $this->foreign->id])->assertSessionHasErrors('home_airport_id');
    $put(['airline_id' => $this->other->id, 'home_airport_id' => $this->own->id])->assertSessionHasErrors('home_airport_id');
    // Omitting the home must not get around the check.
    $put(['airline_id' => $this->other->id])->assertSessionHasErrors('home_airport_id');
    $put(['airline_id' => $this->other->id, 'home_airport_id' => $this->foreign->id])->assertSessionHasNoErrors();
});

it('lets a pilot keep a home that no longer fits', function (): void {
    $this->pilot->update(['home_airport_id' => $this->foreign->id]);

    $this->actingAs($this->pilot)->put(route('frontend.profile.update', $this->pilot), [
        'name' => 'New Name', 'email' => $this->pilot->email, 'airline_id' => $this->mine->id, 'home_airport_id' => $this->foreign->id,
    ])->assertSessionHasNoErrors();

    expect($this->pilot->refresh()->name)->toBe('New Name');
});

it('asks for a new home when the airline changes, rather than dropping the old one', function (): void {
    Airport::factory()->create(['hub' => true]);
    $put = fn (array $input) => $this->actingAs($this->pilot)->put(route('frontend.profile.update', $this->pilot), [
        'name' => 'Ada', 'email' => $this->pilot->email, 'airline_id' => $this->other->id, 'home_airport_id' => '', ...$input,
    ]);

    $put([])->assertSessionHasErrors(['home_airport_id' => __('airports.choose_home')]);
    expect($this->pilot->refresh()->home_airport_id)->toBe($this->own->id);

    // Clearing the home on purpose still works while the airline stays.
    $put(['airline_id' => $this->mine->id])->assertSessionHasNoErrors();
    expect($this->pilot->refresh()->home_airport_id)->toBeNull();

    // Nothing to lose any more.
    $put([])->assertSessionHasNoErrors();
});

it('lets a pilot join an airline that has no hub to choose', function (): void {
    $this->foreign->airlines()->sync([$this->mine->id]);

    $this->actingAs($this->pilot)->put(route('frontend.profile.update', $this->pilot), [
        'name' => 'Ada', 'email' => $this->pilot->email, 'airline_id' => $this->other->id, 'home_airport_id' => '',
    ])->assertSessionHasNoErrors();
});
