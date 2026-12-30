<?php

declare(strict_types=1);

use App\Models\User;
use App\Services\PermissionRegistry;
use Illuminate\Support\Facades\Hash;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->withoutVite();
    $client = app(ClientRepository::class)->createDeviceAuthorizationGrantClient('ACARS', false);
    $this->clientId = $client->getKey();
    $this->device = $this->postJson('/oauth/device/code', ['client_id' => $this->clientId])->assertOk()->json();
});

it('shows the user code and gives a working token after the pilot confirms', function (): void {
    $pilot = User::factory()->create();

    $this->actingAs($pilot)
        ->get('/oauth/device/authorize?user_code='.$this->device['user_code'])
        ->assertOk()
        ->assertSeeText($this->device['user_code']);

    $this->post('/oauth/device/authorize', ['auth_token' => session('authToken')])
        ->assertRedirect(route('passport.device'))
        ->assertSessionHas('status', 'authorization-approved');

    $this->get(route('passport.device'))->assertSeeText(__('oauth.device_approved_title'));

    $token = $this->postJson('/oauth/token', [
        'grant_type'  => 'urn:ietf:params:oauth:grant-type:device_code',
        'client_id'   => $this->clientId,
        'device_code' => $this->device['device_code'],
    ])->assertOk()->json('access_token');

    app('auth')->forgetGuards();

    $this->withToken($token)->getJson('/api/user')->assertOk()->assertJsonPath('data.id', $pilot->id);
});

it('gives no token after the pilot cancels', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/oauth/device/authorize?user_code='.$this->device['user_code'])
        ->assertOk();

    $this->followingRedirects()
        ->delete('/oauth/device/authorize', ['auth_token' => session('authToken')])
        ->assertSeeText(__('oauth.device_denied_title'));

    $this->postJson('/oauth/token', [
        'grant_type'  => 'urn:ietf:params:oauth:grant-type:device_code',
        'client_id'   => $this->clientId,
        'device_code' => $this->device['device_code'],
    ])->assertUnauthorized()->assertJsonPath('error', 'access_denied');
});

it('brings a signed-out pilot back to the same code after the login', function (): void {
    $pilot = User::factory()->create(['password' => Hash::make('secret-pass-123')]);
    $confirmPage = route('passport.device.authorizations.authorize', ['user_code' => $this->device['user_code']]);

    $this->get($this->device['verification_uri_complete'])->assertRedirect($confirmPage);
    $this->get($confirmPage)->assertRedirect(route('login'));

    $this->post('/login', ['email' => $pilot->email, 'password' => 'secret-pass-123'])
        ->assertRedirect($confirmPage);
});

it('shows an error for a wrong code', function (): void {
    $this->actingAs(User::factory()->create())
        ->followingRedirects()
        ->get('/oauth/device/authorize?user_code=BBBBBBBB')
        ->assertOk()
        ->assertSeeText(__('oauth.device_code_invalid'));
});

it('accepts a code typed in small letters', function (): void {
    $this->actingAs(User::factory()->create())
        ->get('/oauth/device/authorize?user_code='.strtolower($this->device['user_code']))
        ->assertOk()
        ->assertSeeText($this->device['user_code']);
});

it('lists a permission scope only for a pilot who has the permission', function (): void {
    app(PermissionRegistry::class)->registerApiScope('edit_acars', 'ACARS', 'Edit ACARS settings');
    Passport::tokensCan(Passport::$scopes + ['edit_acars' => 'Edit ACARS settings']);
    Permission::findOrCreate('edit_acars', 'web');

    $code = $this->postJson('/oauth/device/code', ['client_id' => $this->clientId, 'scope' => 'user:read edit_acars'])
        ->json('user_code');
    $consent = app(ClientRepository::class)->createAuthorizationCodeGrantClient('Tracker', ['https://example.com/cb'], false);
    $pages = [
        '/oauth/device/authorize?user_code='.$code,
        '/oauth/authorize?'.http_build_query([
            'client_id'             => $consent->getKey(),
            'redirect_uri'          => 'https://example.com/cb',
            'response_type'         => 'code',
            'scope'                 => 'user:read edit_acars',
            'code_challenge'        => str_repeat('a', 43),
            'code_challenge_method' => 'S256',
        ]),
    ];

    $pilot = User::factory()->create();
    $staff = User::factory()->create()->givePermissionTo('edit_acars');

    foreach ($pages as $page) {
        $this->actingAs($pilot)->get($page)->assertOk()->assertDontSeeText('Edit ACARS settings');
        $this->actingAs($staff)->get($page)->assertOk()->assertSeeText('Edit ACARS settings');
    }
});
