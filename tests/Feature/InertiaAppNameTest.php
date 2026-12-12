<?php

declare(strict_types=1);

use App\Http\Middleware\HandleInertiaRequests;
use App\Services\SettingService;
use Illuminate\Http\Request;

it('shares the branding airline name as appName', function (): void {
    app(SettingService::class)->save('general.site_name', 'Acme Virtual');

    $request = Request::create('/dashboard');
    $request->setLaravelSession(app('session')->driver());

    expect(app(HandleInertiaRequests::class)->share($request)['appName'])->toBe('Acme Virtual');
});
