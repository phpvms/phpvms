<?php

use App\Filament\Resources\Invites\Pages\ManageInvites;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Invite;
use App\Models\User;
use App\Support\Timezonelist;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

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

test('the admin cannot invite an address that already has an account', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    createAdminUser();
    updateSetting('general.invite_only_registrations', true);
    User::factory()->create(['email' => 'taken@phpvms.net']);

    Livewire::test(ManageInvites::class)
        ->callAction('create', ['email' => 'Taken@phpvms.net'])
        ->assertHasActionErrors(['email' => 'unique']);

    expect(Invite::count())->toBe(0);
});

test('an invite typed with capitals still registers its pilot', function (): void {
    updateSetting('general.invite_only_registrations', true);
    $invite = Invite::create(['email' => 'Invited@phpvms.net', 'token' => 'abc', 'usage_limit' => 1]);

    $this->post('/register', [
        'invite'                => $invite->id,
        'invite_token'          => base64_encode('abc'),
        'name'                  => 'Invited Pilot',
        'email'                 => 'Invited@phpvms.net',
        'password'              => 'secret-password',
        'password_confirmation' => 'secret-password',
        'airline_id'            => Airline::factory()->create()->id,
        'home_airport_id'       => Airport::factory()->create()->id,
        'country'               => 'us',
        'timezone'              => 'America/New_York',
        'toc_accepted'          => '1',
    ])->assertSessionHasNoErrors();

    expect(User::where('email', 'invited@phpvms.net')->exists())->toBeTrue();
});

test('registration starts with the only hub of the first airline', function (): void {
    useAirside();
    $this->withoutVite();
    $hub = Airport::factory()->create(['hub' => true]);
    $hub->airlines()->attach(array_key_first(Airline::selectList()));

    $this->get('/register')->assertViewHas('home_airport', null);

    updateSetting('operations.home_hubs_only', true);
    $this->get('/register')
        ->assertViewHas('home_airport', ['value' => $hub->id, 'label' => $hub->description])
        ->assertSee('airline-changed');

    $chosen = Airport::factory()->create();
    $this->withSession(['_old_input' => ['home_airport_id' => $chosen->id]])
        ->get('/register')
        ->assertViewHas('home_airport', ['value' => $chosen->id, 'label' => $chosen->description]);
});

test('the seven form keeps the airline and home of a failed submit', function (): void {
    updateSetting('general.theme', 'seven');
    updateSetting('operations.home_hubs_only', true);
    $airline = Airline::factory()->create(['name' => 'Second Air']);
    $home = Airport::factory()->create(['hub' => true]);

    $html = $this->withSession(['_old_input' => ['airline_id' => (string) $airline->id, 'home_airport_id' => $home->id]])
        ->get('/register')
        ->assertOk()
        ->assertSee('data-airline-select="#airline_id"', false)
        ->getContent();

    expect($html)->toMatch('/<option value="'.$airline->id.'"\s+selected/')
        ->toContain('<option value="'.$home->id.'">');
});
