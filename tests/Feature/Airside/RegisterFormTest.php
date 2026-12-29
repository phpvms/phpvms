<?php

declare(strict_types=1);

require_once __DIR__.'/Support.php';

/**
 * The registration form after a failed submit.
 */
beforeEach(function (): void {
    useAirside();
    $this->withoutVite();
});

it('keeps the email opt-in checked after a failed submit', function (): void {
    $html = $this->withSession(['_old_input' => ['opt_in' => '1']])
        ->get('/register')
        ->assertOk()
        ->getContent();

    expect($html)->toMatch('/<input[^>]*name="opt_in"[^>]*value="1"[^>]*checked/s');
});
