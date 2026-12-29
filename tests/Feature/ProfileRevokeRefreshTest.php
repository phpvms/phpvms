<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Str;
use Laravel\Passport\ClientRepository;

it('ends the refresh token when the pilot revokes access on the profile page', function (string $route): void {
    $this->withoutVite();
    $pilot = User::factory()->create();
    $client = app(ClientRepository::class)
        ->createAuthorizationCodeGrantClient('Flight Tracker', ['https://example.com/callback']);
    $credentials = ['client_id' => $client->getKey(), 'client_secret' => $client->plainSecret];

    $this->actingAs($pilot)->get('/oauth/authorize?'.http_build_query([
        'client_id'     => $client->getKey(),
        'redirect_uri'  => 'https://example.com/callback',
        'response_type' => 'code',
        'scope'         => 'user:read',
        'state'         => $state = Str::random(),
    ]))->assertOk();

    $redirect = $this->post('/oauth/authorize', [
        'state'      => $state,
        'client_id'  => $client->getKey(),
        'auth_token' => session('authToken'),
    ])->headers->get('Location');
    parse_str((string) parse_url((string) $redirect, PHP_URL_QUERY), $query);

    $refreshToken = $this->postJson('/oauth/token', $credentials + [
        'grant_type'   => 'authorization_code',
        'redirect_uri' => 'https://example.com/callback',
        'code'         => $query['code'],
    ])->assertOk()->json('refresh_token');

    $id = $route === 'frontend.profile.tokens.destroy' ? $pilot->tokens()->sole()->id : $client->getKey();
    $this->delete(route($route, $id))->assertRedirect();

    $this->postJson('/oauth/token', $credentials + [
        'grant_type'    => 'refresh_token',
        'refresh_token' => $refreshToken,
    ])->assertStatus(400)->assertJsonPath('error', 'invalid_grant');
})->with([
    'application' => 'frontend.profile.connections.destroy',
    'token'       => 'frontend.profile.tokens.destroy',
]);
