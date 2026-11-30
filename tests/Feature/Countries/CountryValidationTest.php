<?php

declare(strict_types=1);

use App\Features\Profile\Actions\UpdateProfile;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Country;
use App\Models\User;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Validator;

beforeEach(function (): void {
    // Create a default user to prevent redirection to the installer
    User::factory()->create();
});

it('rejects a hidden country on registration', function (): void {
    Notification::fake();
    Country::find('fr')->update(['enabled' => false]);

    $this->post('/register', [
        'name'                  => 'Test User',
        'email'                 => 'test@phpvms.net',
        'airline_id'            => Airline::factory()->create()->id,
        'home_airport_id'       => Airport::factory()->create(['hub' => true])->id,
        'password'              => 'secret',
        'password_confirmation' => 'secret',
        'toc_accepted'          => true,
        'country'               => 'fr',
    ])->assertSessionHasErrors('country');
});

it('rejects an unknown country on profile update', function (): void {
    $user = User::factory()->create();

    $validator = Validator::make(['country' => 'zz'], ['country' => UpdateProfile::rules($user)['country']]);

    expect($validator->fails())->toBeTrue()
        ->and($validator->errors()->has('country'))->toBeTrue();
});

it("accepts the user's current hidden country", function (): void {
    $user = User::factory()->create(['country' => 'fr']);
    Country::find('fr')->update(['enabled' => false]);

    $validator = Validator::make(['country' => 'fr'], ['country' => UpdateProfile::rules($user)['country']]);

    expect($validator->passes())->toBeTrue();
});
