<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Rank;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

it('lets a user created in the admin sign in with the typed password', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    Livewire::test(CreateUser::class)
        ->fillForm([
            'name'            => 'New Pilot',
            'email'           => 'new.pilot@example.com',
            'password'        => 'Typed-pass-123!',
            'airline_id'      => Airline::factory()->create()->id,
            'home_airport_id' => Airport::factory()->create()->id,
            'state'           => UserState::ACTIVE,
            'pilot_id'        => 999,
            'rank_id'         => Rank::factory()->create()->id,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    auth()->logout();

    $this->post('/login', ['email' => 'new.pilot@example.com', 'password' => 'Typed-pass-123!']);

    $this->assertAuthenticatedAs(User::where('email', 'new.pilot@example.com')->sole());
});
