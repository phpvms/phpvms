<?php

declare(strict_types=1);

require_once __DIR__.'/../Support.php';

use App\Features\Profile\Livewire\ProfileEdit;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->pilot = useAirside();
    $this->withoutVite();
    $this->actingAs($this->pilot);
});

it('changes the password only with the current one', function (): void {
    $hash = $this->pilot->password;
    $form = Livewire::test(ProfileEdit::class, ['part' => 'password'])
        ->set('form.password', 'n3w-Passw0rd!')
        ->set('form.password_confirmation', 'n3w-Passw0rd!');

    $form->call('save', 'password')->assertHasErrors(['form.current_password' => 'required_with']);
    $form->set('form.current_password', 'wrong')->call('save', 'password')->assertHasErrors(['form.current_password' => 'current_password']);
    expect($this->pilot->refresh()->password)->toBe($hash);

    $form->set('form.current_password', 'secret')->call('save', 'password')->assertHasNoErrors();
    // Stays on the page: fields cleared, old errors gone, toast from the component
    $form->assertNoRedirect()->assertHasNoErrors()->assertDispatched('ts-ui:toast')->assertDispatched('profile-saved')
        ->assertSet('form.current_password', null)->assertSet('form.password', null)->assertSet('form.password_confirmation', null);
    expect(Hash::check('n3w-Passw0rd!', $this->pilot->refresh()->password))->toBeTrue();
});

it('ignores a stale current password when no new one is given', function (): void {
    Livewire::test(ProfileEdit::class)
        ->set('form.current_password', 'stale-autofill')
        ->call('save')
        ->assertHasNoErrors();
});

it('refuses a wrong current password on PUT profile too', function (): void {
    $hash = $this->pilot->password;

    $this->put(route('frontend.profile.update', $this->pilot->id), [
        'name'                  => $this->pilot->name,
        'email'                 => $this->pilot->email,
        'airline_id'            => $this->pilot->airline_id,
        'current_password'      => 'wrong',
        'password'              => 'n3w-Passw0rd!',
        'password_confirmation' => 'n3w-Passw0rd!',
    ])->assertSessionHasErrors('current_password');

    expect($this->pilot->refresh()->password)->toBe($hash);
});
