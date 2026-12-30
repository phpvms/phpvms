<?php

declare(strict_types=1);

require_once __DIR__.'/../Support.php';

use App\Features\Profile\Livewire\ProfileEdit;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\User;
use App\Models\UserField;
use App\Models\UserFieldValue;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/**
 * 7.10: the ProfileEdit form object and the home airport search.
 */
beforeEach(function (): void {
    $this->pilot = useAirside();
    $this->withoutVite();
    $this->actingAs($this->pilot);
});

it('starts from the saved profile', function (): void {
    $this->pilot->update(['name' => 'Ada Lovelace', 'simbrief_username' => 'ada']);

    Livewire::test(ProfileEdit::class)
        ->assertSet('form.name', 'Ada Lovelace')
        ->assertSet('form.email', $this->pilot->email)
        ->assertSet('form.simbrief_username', 'ada');
});

it('saves the profile with a lower-cased email and the opt-in coerced', function (): void {
    $field = UserField::query()->create(['name' => 'Favourite Type', 'internal' => false, 'active' => true]);

    Livewire::test(ProfileEdit::class)
        ->set('form.name', 'New Name')
        ->set('form.email', '  New.Address@Example.COM ')
        ->set('form.opt_in', true)
        ->set('form.simbrief_username', 'newname')
        ->set('form.fields.field_'.$field->slug, 'B738')
        ->call('save')
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertDispatched('ts-ui:toast');

    $this->pilot->refresh();

    expect($this->pilot->name)->toBe('New Name')
        ->and($this->pilot->email)->toBe('new.address@example.com')
        ->and((bool) $this->pilot->opt_in)->toBeTrue()
        ->and($this->pilot->simbrief_username)->toBe('newname')
        ->and(UserFieldValue::query()->where(['user_id' => $this->pilot->id, 'user_field_id' => $field->id])->value('value'))->toBe('B738');
});

it('unchecking opt-in turns it off', function (): void {
    $this->pilot->update(['opt_in' => true]);

    Livewire::test(ProfileEdit::class)
        ->set('form.opt_in', false)
        ->call('save')
        ->assertHasNoErrors();

    expect((bool) $this->pilot->refresh()->opt_in)->toBeFalse();
});

it('keeps the password when the fields are blank and changes it when given', function (): void {
    $hash = $this->pilot->password;

    Livewire::test(ProfileEdit::class)->call('save')->assertHasNoErrors();
    expect($this->pilot->refresh()->password)->toBe($hash);

    Livewire::test(ProfileEdit::class)
        ->set('form.current_password', 'secret')
        ->set('form.password', 'n3w-Passw0rd!')
        ->set('form.password_confirmation', 'n3w-Passw0rd!')
        ->call('save')
        ->assertHasNoErrors();

    expect(Hash::check('n3w-Passw0rd!', $this->pilot->refresh()->password))->toBeTrue();
});

it('shows the rule errors under the fields', function (): void {
    $other = User::factory()->create();
    $field = UserField::query()->create(['name' => 'Callsign', 'internal' => false, 'active' => true, 'show_on_registration' => true, 'required' => true]);

    Livewire::test(ProfileEdit::class)
        ->set('form.name', '')
        ->set('form.email', strtoupper($other->email))
        ->set('form.password', 'n3w-Passw0rd!')
        ->set('form.password_confirmation', 'different')
        ->set('form.fields.field_'.$field->slug, '')
        ->call('save')
        ->assertHasErrors(['form.name' => 'required', 'form.email' => 'unique', 'form.password' => 'confirmed', 'form.fields.field_'.$field->slug => 'required'])
        ->assertNoRedirect();

    expect($this->pilot->refresh()->email)->not->toBe($other->email);
});

it('stores an uploaded avatar through UpdateProfile', function (): void {
    $disk = Storage::fake(config('filesystems.public_files'));
    $target = 'avatars/'.$this->pilot->ident.'.png';

    Livewire::test(ProfileEdit::class)
        ->set('form.avatar', UploadedFile::fake()->image('me.png', 200, 200))
        ->call('save')
        ->assertHasNoErrors()
        ->assertSet('form.avatar', null);

    expect($this->pilot->refresh()->getRawOriginal('avatar'))->toBe('avatars/'.$this->pilot->ident.'.png')
        ->and($disk->exists($target))->toBeTrue();
})->skip(!extension_loaded('gd'), 'GD is not available');

it('rejects an avatar that is not a jpeg or png when saving', function (): void {
    Livewire::test(ProfileEdit::class)
        ->set('form.avatar', UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf'))
        ->call('save')
        ->assertHasErrors(['form.avatar'])
        ->assertNoRedirect();
});

it('does not search for fewer than two characters', function (): void {
    Airport::factory()->create(['icao' => 'KJFK', 'name' => 'John F Kennedy']);

    $component = Livewire::test(ProfileEdit::class)->set('airportSearch', 'K');

    expect($component->get('airportResults'))->toBe([]);
});

it('searches airports from two characters and picks one as the home airport', function (): void {
    $airport = Airport::factory()->create(['icao' => 'KJFK', 'name' => 'John F Kennedy']);
    Airport::factory()->create(['icao' => 'EGLL', 'name' => 'Heathrow']);

    $component = Livewire::test(ProfileEdit::class)->set('airportSearch', 'KJ');

    expect(collect($component->get('airportResults'))->pluck('label')->all())->toBe(['KJFK - John F Kennedy']);

    $component
        ->call('chooseAirport', $airport->id)
        ->assertSet('form.home_airport_id', $airport->id)
        ->assertSet('airportLabel', 'KJFK - John F Kennedy')
        ->assertSet('airportSearch', '')
        ->call('save')
        ->assertHasNoErrors();

    expect($this->pilot->refresh()->home_airport_id)->toBe($airport->id);
});

it('limits the search to hubs when operations.home_hubs_only is on', function (): void {
    updateSetting('operations.home_hubs_only', true);
    Airport::factory()->create(['icao' => 'KHUB', 'name' => 'Hub Field', 'hub' => true]);
    Airport::factory()->create(['icao' => 'KOUT', 'name' => 'Hub Outstation', 'hub' => false]);

    $component = Livewire::test(ProfileEdit::class)->set('airportSearch', 'Hub');

    expect(collect($component->get('airportResults'))->pluck('label')->all())->toBe(['KHUB - Hub Field']);
});

it('clears the home airport', function (): void {
    $airport = Airport::factory()->create();
    $this->pilot->update(['home_airport_id' => $airport->id]);

    Livewire::test(ProfileEdit::class)
        ->assertSet('form.home_airport_id', $airport->id)
        ->call('clearAirport')
        ->assertSet('form.home_airport_id', null);
});

it('refuses a guest', function (): void {
    auth()->logout();

    Livewire::test(ProfileEdit::class)->assertForbidden();
});

it('deletes the previous avatar from the public files disk when a new one is stored', function (): void {
    $disk = Storage::fake(config('filesystems.public_files'));
    $previous = 'avatars/'.$this->pilot->ident.'.jpg';
    $disk->put($previous, 'old');
    $this->pilot->forceFill(['avatar' => 'avatars/'.$this->pilot->ident.'.jpg'])->save();

    Livewire::test(ProfileEdit::class)
        ->set('form.avatar', UploadedFile::fake()->image('me.png', 200, 200))
        ->call('save')
        ->assertHasNoErrors();

    expect($disk->exists($previous))->toBeFalse();
})->skip(!extension_loaded('gd'), 'GD is not available');

it('writes a resized avatar to the public files disk with the real image manager', function (): void {
    $disk = Storage::fake(config('filesystems.public_files'));
    $target = 'avatars/'.$this->pilot->ident.'.png';

    Livewire::test(ProfileEdit::class)
        ->set('form.avatar', UploadedFile::fake()->image('me.png', 400, 300))
        ->call('save')
        ->assertHasNoErrors();

    expect($disk->exists($target))->toBeTrue();
    [$width, $height] = getimagesize($disk->path($target));
    expect($width)->toBe((int) config('phpvms.avatar.width'))
        ->and($height)->toBe((int) config('phpvms.avatar.height'));
})->skip(!extension_loaded('gd'), 'GD is not available');

it('starts from the saved custom field values', function (): void {
    // Two values: Laravel only blocks a lazy load on a model fetched together with others.
    $type = UserField::query()->create(['name' => 'Favourite Type', 'internal' => false, 'active' => true]);
    $hub = UserField::query()->create(['name' => 'Favourite Hub', 'internal' => false, 'active' => true]);
    UserFieldValue::query()->create(['user_id' => $this->pilot->id, 'user_field_id' => $type->id, 'value' => 'A320']);
    UserFieldValue::query()->create(['user_id' => $this->pilot->id, 'user_field_id' => $hub->id, 'value' => 'KJFK']);

    Livewire::test(ProfileEdit::class)
        ->assertSet('form.fields.field_'.$type->slug, 'A320')
        ->assertSet('form.fields.field_'.$hub->slug, 'KJFK');
});

it('keeps the previous avatar when the disk write fails', function (): void {
    $disk = Storage::fake(config('filesystems.public_files'));
    $previous = 'avatars/'.$this->pilot->ident.'.jpg';
    $disk->put($previous, 'old');
    $this->pilot->forceFill(['avatar' => $previous])->save();

    $failing = Mockery::mock($disk)->makePartial();
    $failing->shouldReceive('put')->andReturn(false);
    Storage::set(config('filesystems.public_files'), $failing);

    Livewire::test(ProfileEdit::class)
        ->set('form.avatar', UploadedFile::fake()->image('me.png', 200, 200))
        ->call('save')
        ->assertHasErrors(['form.avatar']);

    expect($this->pilot->refresh()->getRawOriginal('avatar'))->toBe($previous)
        ->and($disk->exists($previous))->toBeTrue();
})->skip(!extension_loaded('gd'), 'GD is not available');

it('saves only the section whose Save button was pressed', function (): void {
    $this->pilot->update(['name' => 'Old Name', 'simbrief_username' => 'old']);
    $hash = $this->pilot->password;

    Livewire::test(ProfileEdit::class)
        ->set('form.name', 'New Name')
        ->set('form.simbrief_username', 'new')
        ->set('form.password', 'n3w-Passw0rd!')
        ->set('form.password_confirmation', 'n3w-Passw0rd!')
        ->call('save', 'integrations')
        ->assertHasNoErrors();

    $this->pilot->refresh();

    expect($this->pilot->simbrief_username)->toBe('new')
        ->and($this->pilot->name)->toBe('Old Name')
        ->and($this->pilot->password)->toBe($hash);
});

it('rejects an unknown section', function (): void {
    Livewire::test(ProfileEdit::class)->call('save', 'nope')->assertStatus(404);
});

it('changes the password when a required custom field elsewhere is still empty', function (): void {
    UserField::query()->create(['name' => 'Callsign', 'internal' => false, 'active' => true, 'show_on_registration' => true, 'required' => true]);
    $hash = $this->pilot->password;

    Livewire::test(ProfileEdit::class, ['part' => 'password'])
        ->set('form.current_password', 'secret')
        ->set('form.password', 'n3w-Passw0rd!')
        ->set('form.password_confirmation', 'n3w-Passw0rd!')
        ->call('save', 'password')
        ->assertHasNoErrors();

    expect($this->pilot->refresh()->password)->not->toBe($hash);
});

it('lands back on the tab the section was saved from', function (string $part, string $section): void {
    $component = Livewire::test(ProfileEdit::class, ['part' => $part]);

    if ($section === 'password') {
        $component->set('form.current_password', 'secret')->set('form.password', 'n3w-Passw0rd!')->set('form.password_confirmation', 'n3w-Passw0rd!');
    }

    $component->call('save', $section)
        ->assertHasNoErrors()
        ->assertNoRedirect()
        ->assertDispatched('ts-ui:toast');
})->with([
    'settings' => ['profile', 'integrations'],
    'security' => ['password', 'password'],
]);

/**
 * "Hubs as home airport" is on: the pilot's home is a hub of their airline,
 * and $other has a hub of its own.
 *
 * @return array{home: Airport, other: Airline, otherHub: Airport}
 */
function hubsOfTwoAirlines(User $pilot): array
{
    updateSetting('operations.home_hubs_only', true);

    $home = Airport::factory()->create(['name' => 'Hub Home', 'hub' => true]);
    $home->airlines()->attach($pilot->airline_id);
    $pilot->update(['home_airport_id' => $home->id]);

    $other = Airline::factory()->create();
    $otherHub = Airport::factory()->create(['name' => 'Hub Other', 'hub' => true]);
    $otherHub->airlines()->attach($other->id);

    return ['home' => $home, 'other' => $other, 'otherHub' => $otherHub];
}

it('searches only the hubs of the chosen airline', function (): void {
    ['other' => $other, 'otherHub' => $otherHub] = hubsOfTwoAirlines($this->pilot);

    $component = Livewire::test(ProfileEdit::class)
        ->set('form.airline_id', (string) $other->id)
        ->set('airportSearch', 'Hub');

    expect(array_column($component->get('airportResults'), 'value'))->toBe([$otherHub->id]);
});

it('selects the only hub when the airline changes', function (): void {
    ['other' => $other, 'otherHub' => $otherHub] = hubsOfTwoAirlines($this->pilot);

    Livewire::test(ProfileEdit::class)
        ->set('form.airline_id', (string) $other->id)
        ->assertSet('form.home_airport_id', $otherHub->id)
        ->assertSet('airportLabel', $otherHub->description)
        ->call('save', 'airline')
        ->assertHasNoErrors();

    expect($this->pilot->refresh()->home_airport_id)->toBe($otherHub->id);
});

it('clears a home that no longer fits when there are several hubs', function (): void {
    ['other' => $other] = hubsOfTwoAirlines($this->pilot);
    Airport::factory()->create(['hub' => true]);

    Livewire::test(ProfileEdit::class)
        ->set('form.airline_id', (string) $other->id)
        ->assertSet('form.home_airport_id', null)
        ->assertSet('airportLabel', '')
        ->call('save', 'airline')
        ->assertHasErrors('form.home_airport_id');

    expect($this->pilot->refresh()->home_airport_id)->not->toBeNull();
});

it('keeps a shared hub when the airline changes', function (): void {
    ['home' => $home, 'other' => $other] = hubsOfTwoAirlines($this->pilot);
    $home->airlines()->attach($other->id);

    Livewire::test(ProfileEdit::class)
        ->set('form.airline_id', (string) $other->id)
        ->assertSet('form.home_airport_id', $home->id)
        ->assertSet('airportLabel', $home->description);
});

it('brings the saved home back when the airline is changed back', function (): void {
    ['home' => $home, 'other' => $other] = hubsOfTwoAirlines($this->pilot);
    // The saved home does not fit the saved airline either.
    $home->airlines()->sync([Airline::factory()->create()->id]);

    Livewire::test(ProfileEdit::class)
        ->set('form.airline_id', (string) $other->id)
        ->set('form.airline_id', (string) $this->pilot->airline_id)
        ->assertSet('form.home_airport_id', $home->id)
        ->assertSet('airportLabel', $home->description);
});

it('leaves the home alone when any airport is allowed', function (): void {
    ['home' => $home, 'other' => $other] = hubsOfTwoAirlines($this->pilot);
    updateSetting('operations.home_hubs_only', false);

    Livewire::test(ProfileEdit::class)
        ->set('form.airline_id', (string) $other->id)
        ->assertSet('form.home_airport_id', $home->id);
});

it('sends the airline as soon as it changes', function (): void {
    Livewire::test(ProfileEdit::class)->assertSeeHtml('wire:model.live="form.airline_id"');
});

it('shows the saved home again when another section is saved', function (): void {
    ['home' => $home, 'other' => $other] = hubsOfTwoAirlines($this->pilot);

    Livewire::test(ProfileEdit::class)
        ->set('form.airline_id', (string) $other->id)
        ->call('save', 'account')
        ->assertHasNoErrors()
        ->assertSet('form.home_airport_id', $home->id)
        ->assertSet('airportLabel', $home->description);
});
