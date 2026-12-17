<?php

declare(strict_types=1);

use App\Features\OAuth\Helpers\OAuthConnectionService;
use App\Features\OAuth\OAuthService;
use App\Models\OAuthConnection;
use App\Models\User;
use App\Models\UserOAuthToken;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Exception\ServerException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Log;
use Laravel\Socialite\Contracts\Provider;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\Token;
use Laravel\Socialite\Two\User as SocialiteUser;
use SocialiteProviders\Manager\Config;
use SocialiteProviders\OpenIDConnect\Provider as OpenIdConnectProvider;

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
    // What Socialite's own drivers throw when the answer has no refresh token.
    'incomplete answer' => fn (): TypeError => new TypeError('Argument #2 ($refreshToken) must be of type string, null given'),
]);

test('an account unlinked during the refresh does not stop the other tokens from refreshing', function (): void {
    OAuthConnection::query()->updateOrCreate([
        'connection_id' => 'discord',
    ], [
        'display_name'  => 'Discord',
        'provider'      => 'discord',
        'client_id'     => 'client-id',
        'client_secret' => 'client-secret',
        'enabled'       => true,
    ]);

    [$unlinked, $kept] = collect(['first', 'second'])->map(fn (string $name) => UserOAuthToken::query()->create([
        'user_id'       => User::factory()->create()->id,
        'connection_id' => 'discord',
        'token'         => $name.'-token',
        'refresh_token' => $name.'-refresh-token',
        'expires_at'    => now()->addHour(),
    ]))->all();

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('refreshToken')->twice()->andReturnUsing(function (string $refreshToken) use ($unlinked): Token {
        if ($refreshToken === 'first-refresh-token') {
            UserOAuthToken::query()->whereKey($unlinked->id)->delete();
        }

        return new Token('new-token', 'new-refresh-token', 3600, []);
    });
    Socialite::shouldReceive('extend')->with('discord', Mockery::type(Closure::class));
    Socialite::shouldReceive('driver')->with('discord')->andReturn($provider);

    app(OAuthService::class)->refreshTokensBeforeTheyExpire();

    expect(UserOAuthToken::query()->whereKey($unlinked->id)->exists())->toBeFalse()
        ->and($kept->refresh()->token)->toBe('new-token');
});

test('an OpenID Connect token is refreshed from the raw answer of its driver', function (array $answer, string $accessToken, string $refreshToken): void {
    $connection = OAuthConnection::query()->create([
        'connection_id' => 'my-sso',
        'display_name'  => 'My SSO',
        'provider'      => 'openidconnect',
        'client_id'     => 'client-id',
        'client_secret' => 'client-secret',
        'configuration' => ['base_url' => 'https://sso.example.com'],
        'enabled'       => true,
    ]);
    $token = UserOAuthToken::query()->create([
        'user_id'       => User::factory()->create()->id,
        'connection_id' => 'my-sso',
        'token'         => 'old-token',
        'refresh_token' => 'old-refresh-token',
        'expires_at'    => now()->addHour(),
    ]);

    $driver = new OpenIdConnectProvider(request(), 'client-id', 'client-secret', 'https://example.com/callback');
    $driver->setConfig(new Config('client-id', 'client-secret', 'https://example.com/callback', ['base_url' => 'https://sso.example.com']));
    $driver->setHttpClient(new Client(['handler' => new MockHandler([
        new Response(200, [], json_encode(['token_endpoint' => 'https://sso.example.com/token'])),
        new Response(200, [], json_encode($answer)),
    ])]));
    Socialite::shouldReceive('extend');
    Socialite::shouldReceive('driver')->once()->with(app(OAuthConnectionService::class)->driverFor($connection))->andReturn($driver);

    app(OAuthService::class)->refreshTokensBeforeTheyExpire();

    expect($token->refresh()->token)->toBe($accessToken)
        ->and($token->refresh_token)->toBe($refreshToken);
})->with([
    'new refresh token'  => [['access_token' => 'new-token', 'refresh_token' => 'new-refresh-token', 'expires_in' => 3600], 'new-token', 'new-refresh-token'],
    'same refresh token' => [['access_token' => 'new-token', 'expires_in' => 3600], 'new-token', 'old-refresh-token'],
    'no access token'    => [['error' => 'temporarily_unavailable'], 'old-token', 'old-refresh-token'],
]);

/** A Discord token due for refresh, whose provider fails with $failure. */
function oauthTokenFailingWith(Throwable $failure): UserOAuthToken
{
    OAuthConnection::query()->updateOrCreate([
        'connection_id' => 'discord',
    ], [
        'display_name'  => 'Discord',
        'provider'      => 'discord',
        'client_id'     => 'client-id',
        'client_secret' => 'client-secret',
        'enabled'       => true,
    ]);

    $provider = Mockery::mock(Provider::class);
    $provider->shouldReceive('refreshToken')->once()->andThrow($failure);
    Socialite::shouldReceive('extend')->with('discord', Mockery::type(Closure::class));
    Socialite::shouldReceive('driver')->with('discord')->andReturn($provider);

    return UserOAuthToken::query()->create([
        'user_id'       => User::factory()->create()->id,
        'connection_id' => 'discord',
        'token'         => 'token',
        'refresh_token' => 'refresh-token',
        'expires_at'    => now()->addHour(),
    ]);
}

/*
 * A provider that refuses a refresh token (the pilot revoked the access, or the
 * token was invalidated) is nothing phpVMS can fix: the pilot links the account
 * again. It is a warning. Anything else stays an error.
 */
test('a refresh token the provider refuses is logged as a warning', function (Response $refusal): void {
    Log::spy();
    $token = oauthTokenFailingWith(new ClientException('refused', new Request('POST', 'https://auth.vatsim.net/oauth/token'), $refusal));

    app(OAuthService::class)->refreshToken($token);

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message, array $context): bool => $context['token_id'] === $token->id);
    Log::shouldNotHaveReceived('error');
})->with([
    'revoked (VATSIM)' => fn (): Response => new Response(401, [], '{"error":"invalid_request","error_description":"The refresh token is invalid.","hint":"Token has been revoked"}'),
    'invalid grant'    => fn (): Response => new Response(400, [], '{"error":"invalid_grant"}'),
]);

test('any other refresh failure is still logged as an error', function (Throwable $failure): void {
    Log::spy();
    $token = oauthTokenFailingWith($failure);

    app(OAuthService::class)->refreshToken($token);

    Log::shouldHaveReceived('error')->once()->withArgs(fn (string $message, array $context): bool => $context['token_id'] === $token->id);
    Log::shouldNotHaveReceived('warning');
})->with([
    'gateway timeout'    => fn (): ServerException => new ServerException('504', new Request('POST', 'https://example.com/oauth/token'), new Response(504)),
    'connection timeout' => fn (): ConnectException => new ConnectException('timed out', new Request('POST', 'https://example.com/oauth/token')),
    'discovery failure'  => fn (): InvalidArgumentException => new InvalidArgumentException('Unable to get the OIDC configuration'),
    'incomplete answer'  => fn (): TypeError => new TypeError('Argument #2 ($refreshToken) must be of type string, null given'),
]);
