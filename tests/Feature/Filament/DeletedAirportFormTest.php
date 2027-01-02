<?php

declare(strict_types=1);

use App\Filament\Resources\FlightBundles\Resources\Flight\Pages\CreateFlight;
use App\Filament\Resources\FlightBundles\Resources\Flight\Pages\EditFlight;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

// The picker offers no deleted airport, but one can be deleted while the form is open.
beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    $this->bundle = FlightBundle::factory()->create(['start_date' => null, 'end_date' => null]);
});

it('refuses a new flight whose airport was deleted while the form was open', function (string $field): void {
    $airport = Airport::factory()->create();
    $form = Livewire::test(CreateFlight::class, ['parentRecord' => $this->bundle])
        ->set('data.'.$field, $airport->id);
    $airport->delete();

    $form->call('create')
        ->assertHasFormErrors([$field => __('airports.deleted', ['icao' => $airport->icao])]);
})->with(['dpt_airport_id', 'arr_airport_id', 'alt_airport_id']);

it('keeps a deleted airport a flight already uses, but refuses another', function (): void {
    $flight = Flight::factory()->create(['bundle_id' => $this->bundle->id]);
    Airport::find($flight->arr_airport_id)->delete();
    $other = Airport::factory()->create();

    $form = Livewire::test(EditFlight::class, ['record' => $flight->getRouteKey(), 'parentRecord' => $this->bundle])
        ->set('data.route', 'DCT NEW')
        ->call('save')
        ->assertHasNoFormErrors();
    expect($flight->fresh())->route->toBe('DCT NEW')->arr_airport_id->toBe($flight->arr_airport_id);

    $form->set('data.arr_airport_id', $other->id);
    $other->delete();
    $form->call('save')->assertHasFormErrors(['arr_airport_id']);
    expect($flight->fresh()->arr_airport_id)->toBe($flight->arr_airport_id);
});

// The field is `current_airport_id`, the column `curr_airport_id`.
it('saves a pilot whose current and home airports were deleted', function (): void {
    $airport = Airport::factory()->create();
    $user = User::factory()->create(['home_airport_id' => $airport->id, 'curr_airport_id' => $airport->id]);
    $airport->delete();

    Livewire::test(EditUser::class, ['record' => $user->id])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($user->fresh())->curr_airport_id->toBe($airport->id)->home_airport_id->toBe($airport->id);
});
