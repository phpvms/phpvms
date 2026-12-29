<?php

declare(strict_types=1);

require_once __DIR__.'/Support.php';

it('lets a signed-in pilot sign out from the email verification page', function (): void {
    $pilot = useAirside();
    $this->withoutVite();
    $pilot->forceFill(['email_verified_at' => null])->save();

    $this->actingAs($pilot)
        ->get(route('verification.notice'))
        ->assertOk()
        ->assertSee(url('/logout'), escape: false);
});
