<?php

declare(strict_types=1);

require_once __DIR__.'/../Support.php';

use App\Features\Profile\Livewire\Security;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->pilot = useAirside();
    $this->withoutVite();
    $this->actingAs($this->pilot);
});

it('turns two-factor on and off in place, only after the password is confirmed', function (): void {
    Livewire::test(Security::class)->call('enableTwoFactor')->assertRedirect(route('frontend.profile.security'));
    expect($this->pilot->refresh()->two_factor_secret)->toBeNull();

    $this->withSession(confirmedPasswordSession());

    $card = Livewire::test(Security::class)->call('enableTwoFactor')->assertNoRedirect()->assertDispatched('ts-ui:toast');
    expect($this->pilot->refresh()->two_factor_secret)->not->toBeNull();

    $card->set('code', '000000')->call('confirmTwoFactor')->assertHasErrors('code')
        ->call('disableTwoFactor')->assertHasNoErrors();
    expect($this->pilot->refresh()->two_factor_secret)->toBeNull();
});
