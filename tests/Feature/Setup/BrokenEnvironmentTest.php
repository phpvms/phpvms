<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Log;

beforeEach(function (): void {
    config(['app.key' => '']);
    app()->forgetInstance('encrypter');
});

// The test client also runs terminate(), which used to throw a second time.
test('a missing APP_KEY is explained on the page and logged once', function (): void {
    Log::spy();

    $this->get('/login')
        ->assertServiceUnavailable()
        ->assertSee('phpvms cannot start')
        ->assertSee('APP_KEY')
        ->assertSee('https://docs.phpvms.net/v8/getting-started/configuration/config-generator');

    Log::shouldHaveReceived('critical')->once();
    Log::shouldNotHaveReceived('error');
});
