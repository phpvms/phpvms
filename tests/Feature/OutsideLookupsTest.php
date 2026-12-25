<?php

declare(strict_types=1);

use App\Services\AirportService;
use Illuminate\Support\Facades\Http;

it('looks up outside data over https with the code encoded', function (): void {
    Http::fake(['*' => Http::response([], 404)]);

    app(AirportService::class)->lookupAirport('a/b?c=1');

    Http::assertSent(fn ($request): bool => str_ends_with($request->url(), '/v1/airports/a%2Fb%3Fc%3D1'));

    expect(config('phpvms.simbrief_airframes_url'))->toStartWith('https://')
        ->and(config('phpvms.simbrief_layouts_url'))->toStartWith('https://');
});
