<?php

declare(strict_types=1);
use App\Models\Airline;
use App\Models\Airport;
use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;

function signUp(array $extra = []): array
{
    updateSetting('general.disable_registrations', false);

    return [
        'name'                  => 'New Pilot',
        'email'                 => 'new@example.test',
        'airline_id'            => Airline::factory()->create()->id,
        'home_airport_id'       => Airport::factory()->create(['hub' => true])->id,
        'password'              => 'correct-horse',
        'password_confirmation' => 'correct-horse',
        'toc_accepted'          => true,
        ...$extra,
    ];
}

function pilotWithPassword(array $attrs = []): User
{
    return User::factory()->create(['password' => Hash::make('correct-horse'), ...$attrs]);
}

/** A later request from the same browser: the guard has to read the user again. */
function reloadGuard(): void
{
    Auth::forgetGuards();
}

test('a sign-up password needs eight characters', function (): void {
    Notification::fake();
    User::factory()->create();
    updateSetting('general.invite_only_registrations', false);

    $this->post('/register', signUp(['password' => 'seven77', 'password_confirmation' => 'seven77']))
        ->assertSessionHasErrors('password');
    $this->post('/register', signUp(['password' => 'eight888', 'password_confirmation' => 'eight888']))
        ->assertSessionHasNoErrors()->assertRedirect('/dashboard');
});
