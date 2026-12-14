<?php

declare(strict_types=1);

use App\Features\OAuth\OAuthService;
use App\Models\OAuthConnection;
use App\Models\User;
use App\Models\UserOAuthToken;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\ServerException;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;

test('oauth token refresh resolves the socialite driver from its connection', function (): void {
    OAuthConnection::query()->updateOrCreate([
        'connection_id' => 'discord',
    ], [
        'display_name'  => 'Discord',
        'provider'      => 'discord',
        'client_id'     => 'client-id',
        'client_secret' => 'client-secret',
        'enabled'       => true,
    ]);

    $user = User::factory()->create();
    $token = UserOAuthToken::query()->create([
        'user_id'       => $user->id,
        'connection_id' => 'discord',
        'token'         => 'expired-token',
        'refresh_token' => 'refresh-token',
        'expires_at'    => now()->addHour(),
    ]);

    $updatedToken = new SocialiteUser();
    $updatedToken->token = 'new-token';
    $updatedToken->refreshToken = 'new-refresh-token';
    $updatedToken->expiresIn = 3600;

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('refreshToken')
        ->once()
        ->with('refresh-token')
        ->andReturn($updatedToken);
    Socialite::shouldReceive('extend')->once()->with('discord', Mockery::type(Closure::class));
    Socialite::shouldReceive('driver')->once()->with('discord')->andReturn($provider);

    $refreshed = app(OAuthService::class)->refreshToken($token);

    expect($refreshed->connection_id)->toBe('discord')
        ->and($refreshed->token)->toBe('new-token')
        ->and($refreshed->refresh_token)->toBe('new-refresh-token');
});

test('a provider outage does not stop the other tokens from refreshing', function (Throwable $outage): void {
    OAuthConnection::query()->updateOrCreate([
        'connection_id' => 'discord',
    ], [
        'display_name'  => 'Discord',
        'provider'      => 'discord',
        'client_id'     => 'client-id',
        'client_secret' => 'client-secret',
        'enabled'       => true,
    ]);

    $tokens = collect(['first', 'second'])->map(fn (string $name) => UserOAuthToken::query()->create([
        'user_id'       => User::factory()->create()->id,
        'connection_id' => 'discord',
        'token'         => $name.'-token',
        'refresh_token' => $name.'-refresh-token',
        'expires_at'    => now()->addHour(),
    ]));

    $updatedToken = new SocialiteUser();
    $updatedToken->token = 'new-token';
    $updatedToken->refreshToken = 'new-refresh-token';
    $updatedToken->expiresIn = 3600;

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('refreshToken')->once()->with('first-refresh-token')->andThrow($outage);
    $provider->shouldReceive('refreshToken')->once()->with('second-refresh-token')->andReturn($updatedToken);
    Socialite::shouldReceive('extend')->with('discord', Mockery::type(Closure::class));
    Socialite::shouldReceive('driver')->with('discord')->andReturn($provider);

    app(OAuthService::class)->refreshTokensBeforeTheyExpire();

    expect($tokens[0]->refresh()->refresh_token)->toBe('first-refresh-token')
        ->and($tokens[1]->refresh()->refresh_token)->toBe('new-refresh-token');
})->with([
    'gateway timeout'    => fn (): ServerException => new ServerException('504', new Request('POST', 'https://example.com/oauth/token'), new Response(504)),
    'connection timeout' => fn (): ConnectException => new ConnectException('timed out', new Request('POST', 'https://example.com/oauth/token')),
    // What the OpenID Connect driver throws when its discovery document is unreachable.
    'discovery failure' => fn (): InvalidArgumentException => new InvalidArgumentException('Unable to get the OIDC configuration'),
]);
