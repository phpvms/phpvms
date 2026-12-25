<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Features\OAuth\Helpers\InvalidOidcLogoutToken;
use App\Features\OAuth\Helpers\OidcLogoutTokenValidator;
use App\Features\Setup\Actions\ResolveSiteState;
use App\Features\Setup\Enums\SiteState;
use App\Features\Setup\Support\CachedPendingWork;
use App\Features\Setup\Support\SetupRunState;
use App\Features\Setup\Support\UpgradeCompleted;
use App\Http\Middleware\AdminGate;
use App\Http\Middleware\ResponseHeaders;
use App\Http\Middleware\SetupGate;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Invite;
use App\Models\OAuthConnection;
use App\Models\Pirep;
use App\Models\User;
use App\Models\UserField;
use App\Models\UserFieldValue;
use App\Support\InstallMarker;
use Database\Seeders\RolesPermissionsSeeder;
use Firebase\JWT\JWT;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;
use Illuminate\Mail\Events\MessageSent;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\RateLimiter;

use function Pest\Laravel\seed;

function signUp(array $extra = []): array
{
    updateSetting('general.disable_registrations', false);

    return [
        'name'                  => 'New Pilot',
        'email'                 => 'new@example.test',
        'airline_id'            => Airline::factory()->create()->id,
        'home_airport_id'       => Airport::factory()->create(['hub' => true])->id,
        'password'              => 'correct-horse',
        'password_confirmation' => 'correct-horse',
        'toc_accepted'          => true,
        ...$extra,
    ];
}

function pilotWithPassword(array $attrs = []): User
{
    return User::factory()->create(['password' => Hash::make('correct-horse'), ...$attrs]);
}

/** A later request from the same browser: the guard has to read the user again. */
function reloadGuard(): void
{
    Auth::forgetGuards();
}

test('registration stores only the fields the form asks for', function (): void {
    Notification::fake();
    User::factory()->create();
    updateSetting('general.invite_only_registrations', false);
    $field = UserField::create(['name' => 'Callsign Wish', 'show_on_registration' => true, 'required' => false, 'internal' => false, 'active' => true]);

    $this->post('/register', signUp([
        'id'                  => 4242,
        'pilot_id'            => 777,
        'rank_id'             => 99,
        'flights'             => 9999,
        'flight_time'         => 600000,
        'notes'               => 'from-the-form',
        'email_verified_at'   => '2020-01-01 00:00:00',
        'transfer_time'       => 2,
        'field_'.$field->slug => 'Maverick',
    ]))->assertRedirect('/dashboard');

    $user = User::where('email', 'new@example.test')->sole();

    expect($user->id)->not->toBe(4242)
        ->and($user->pilot_id)->not->toBe(777)
        ->and($user->rank_id)->not->toBe(99)
        ->and($user->flights)->toBe(0)
        ->and($user->flight_time)->toBe(0)
        ->and($user->notes)->not->toBe('from-the-form')
        ->and($user->email_verified_at)->toBeNull()
        ->and($user->transfer_time)->toBe(120)
        ->and(UserFieldValue::where('user_id', $user->id)->sole()->value)->toBe('Maverick');
});

test('a sign-up password needs eight characters', function (): void {
    Notification::fake();
    User::factory()->create();
    updateSetting('general.invite_only_registrations', false);

    $this->post('/register', signUp(['password' => 'seven77', 'password_confirmation' => 'seven77']))
        ->assertSessionHasErrors('password');
    $this->post('/register', signUp(['password' => 'eight888', 'password_confirmation' => 'eight888']))
        ->assertSessionHasNoErrors()->assertRedirect('/dashboard');
});

test('an invite counts its last use once', function (): void {
    Notification::fake();
    User::factory()->create();
    updateSetting('general.invite_only_registrations', true);
    $invite = Invite::create(['token' => 'secret-token', 'usage_limit' => 1, 'usage_count' => 0]);
    $data = signUp(['invite' => $invite->id, 'invite_token' => base64_encode('secret-token')]);

    // The count changes after this request has read the invite.
    $raced = false;
    DB::listen(function ($query) use (&$raced, $invite): void {
        if (!$raced && str_starts_with($query->sql, 'select') && str_contains($query->sql, 'invites')) {
            $raced = true;
            Invite::whereKey($invite->id)->update(['usage_count' => 1]);
        }
    });

    $this->post('/register', $data)->assertForbidden();

    expect(User::where('email', 'new@example.test')->exists())->toBeFalse();
});

test('an account that may no longer sign in loses its session and remember cookie', function (UserState $state): void {
    $user = pilotWithPassword();
    $login = $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse', 'remember' => 'on']);
    $recaller = Auth::guard('web')->getRecallerName();
    $cookie = $login->getCookie($recaller)->getValue();

    reloadGuard();
    $this->get('/api/activity')->assertOk();

    $user->forceFill(['state' => $state])->save();

    reloadGuard();
    $this->get('/api/activity')->assertUnauthorized();

    $this->flushSession();
    reloadGuard();
    $this->withCookie($recaller, $cookie)->get('/api/activity')->assertUnauthorized();
})->with([UserState::PENDING, UserState::REJECTED, UserState::SUSPENDED, UserState::DELETED]);

test('a password changed elsewhere ends this session', function (): void {
    $user = pilotWithPassword();
    $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse']);
    reloadGuard();
    $this->get('/api/activity')->assertOk();

    $user->forceFill(['password' => Hash::make('another-password')])->save();

    reloadGuard();
    $this->get('/api/activity')->assertUnauthorized();
});

test('changing your own password keeps you signed in', function (): void {
    Notification::fake();
    $user = pilotWithPassword(['airline_id' => Airline::factory()->create()->id]);
    $this->post('/login', ['email' => $user->email, 'password' => 'correct-horse']);
    reloadGuard();

    $this->put('/profile/'.$user->id, [
        'name'                  => $user->name,
        'email'                 => $user->email,
        'airline_id'            => $user->airline_id,
        'current_password'      => 'correct-horse',
        'password'              => 'another-password',
        'password_confirmation' => 'another-password',
    ])->assertSessionHasNoErrors();

    reloadGuard();
    $this->get('/api/activity')->assertOk();
    expect(Hash::check('another-password', $user->fresh()->password))->toBeTrue();
});

test('the login limit holds per account when the client address changes', function (): void {
    $user = pilotWithPassword(['pilot_id' => 7]);
    // The same pilot, typed as email and as two pilot IDs.
    $logins = [$user->email, $user->ident, $user->airline->icao.'007'];

    foreach (range(1, 11) as $attempt) {
        $response = $this->post('/login', ['email' => $logins[$attempt % 3], 'password' => 'wrong'], ['X-Forwarded-For' => '10.0.0.'.$attempt]);
    }

    $response->assertTooManyRequests();
});

test('mail links use APP_URL', function (): void {
    $user = pilotWithPassword();
    config(['app.url' => 'https://va.example.test']);
    $mail = '';
    Event::listen(function (MessageSent $event) use (&$mail): void {
        $mail .= $event->sent->getOriginalMessage()->toString();
    });

    $this->post('/password/email', ['email' => $user->email], ['X-Forwarded-Host' => 'other.example']);

    // Undo the quoted-printable line wrapping.
    expect(quoted_printable_decode($mail))->toContain('https://va.example.test/password/reset/')->not->toContain('other.example')
        // Only while sending: the rest of the request is unchanged.
        ->and(url('/x'))->not->toStartWith('https://va.example.test');
});

test('with a blank APP_URL, mail links use the address an admin signed in on', function (): void {
    seed(RolesPermissionsSeeder::class);
    $this->withMiddleware(AdminGate::class);
    $pilot = pilotWithPassword();
    config(['app.url' => '']);
    $mail = '';
    Event::listen(function (MessageSent $event) use (&$mail): void {
        $mail .= $event->sent->getOriginalMessage()->toString();
    });

    // Only an admin visit records the address.
    $this->get('https://other.example/admin');
    $this->actingAs($pilot)->get('https://other.example/admin')->assertForbidden();
    reloadGuard();
    $this->actingAs(createAdminUser())->get('https://va.example.test/admin')->assertOk();

    $this->flushSession();
    reloadGuard();
    $this->post('/password/email', ['email' => $pilot->email], ['X-Forwarded-Host' => 'other.example']);

    expect(quoted_printable_decode($mail))->toContain('https://va.example.test/password/reset/')->not->toContain('other.example');
});

test('signed-in and sign-in pages refuse to be framed, public pages stay embeddable', function (): void {
    $user = pilotWithPassword();

    $this->get('/login')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('X-Content-Type-Options', 'nosniff');
    $this->get('/live')->assertHeaderMissing('X-Frame-Options');
    $this->actingAs($user)->get('/live')->assertHeader('X-Frame-Options', 'SAMEORIGIN');
});

test('the logout link works from the same site only', function (): void {
    $user = pilotWithPassword();

    $this->actingAs($user)->get('/logout', ['Sec-Fetch-Site' => 'cross-site'])->assertRedirect('/');
    $this->assertAuthenticated();

    $this->get('/logout', ['Sec-Fetch-Site' => 'same-origin']);
    $this->assertGuest();
});

test('without Sec-Fetch-Site the logout link checks the referring host', function (): void {
    $user = pilotWithPassword();

    $this->actingAs($user)->get('/logout', ['Referer' => 'https://other.example/page'])->assertRedirect('/');
    $this->assertAuthenticated();

    $this->get('/logout', ['Referer' => url('/dashboard')]);
    $this->assertGuest();
});

test('a password change also ends the session on the map flight details', function (): void {
    $user = pilotWithPassword();
    $url = '/api/map/pirep/'.Pirep::factory()->create(['user_id' => $user->id])->id;

    $this->actingAs($user)->getJson($url)->assertOk();
    $user->forceFill(['password' => Hash::make('another-password')])->save();

    $this->getJson($url)->assertUnauthorized();
});

test('a login that matches nobody has its own limit, apart from the account with that id', function (): void {
    $limits = RateLimiter::limiter('login')(Request::create('/login', 'POST', ['email' => '999999']));

    expect($limits[1]->key)->toBe('unknown|999999');
});

test('responses sent early by the setup check carry the headers too', function (): void {
    $global = app(Kernel::class)->getGlobalMiddleware();

    expect(array_search(ResponseHeaders::class, $global, true))->toBeLessThan(array_search(SetupGate::class, $global, true));
});

test('a logout token from the identity provider works once', function (): void {
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $private);
    $rsa = openssl_pkey_get_details($key)['rsa'];
    $encode = fn (string $value): string => rtrim(strtr(base64_encode($value), '+/', '-_'), '=');

    Http::fake([
        'https://idp.example.test/.well-known/openid-configuration' => Http::response(['issuer' => 'https://idp.example.test', 'jwks_uri' => 'https://idp.example.test/jwks']),
        'https://idp.example.test/jwks'                             => Http::response(['keys' => [['kty' => 'RSA', 'kid' => 'k', 'alg' => 'RS256', 'n' => $encode($rsa['n']), 'e' => $encode($rsa['e'])]]]),
    ]);
    $connection = new OAuthConnection(['client_id' => 'phpvms', 'configuration' => ['base_url' => 'https://idp.example.test']]);
    $token = JWT::encode([
        'iss'    => 'https://idp.example.test',
        'aud'    => 'phpvms',
        'sub'    => 'pilot',
        'jti'    => 'once',
        'iat'    => time(),
        'exp'    => time() + 120,
        'events' => ['http://schemas.openid.net/event/backchannel-logout' => new stdClass()],
    ], $private, 'RS256', 'k');
    $validator = app(OidcLogoutTokenValidator::class);

    expect($validator->validate($connection, $token)['subject'])->toBe('pilot')
        ->and(fn () => $validator->validate($connection, $token))->toThrow(InvalidOidcLogoutToken::class, 'already used');

    $validator->release();

    expect($validator->validate($connection, $token)['subject'])->toBe('pilot');
});

test('a lost install marker does not open the installer while the database is down', function (): void {
    $dir = sys_get_temp_dir().'/phpvms-marker-'.uniqid();
    mkdir($dir);
    $completed = new UpgradeCompleted($dir.'/completed', databaseSignal: false);
    $completed->write();

    $default = config('database.default');
    config(['database.connections.broken' => ['driver' => 'sqlite', 'database' => '/nonexistent/phpvms.sqlite', 'prefix' => '']]);
    config(['database.default' => 'broken']);

    try {
        $state = new ResolveSiteState(app(SetupRunState::class), $completed, new InstallMarker($dir.'/installed'), app(CachedPendingWork::class));

        expect($state->handle())->toBe(SiteState::Unavailable);
    } finally {
        config(['database.default' => $default]);
        DB::purge('broken');
        unlink($dir.'/completed');
        rmdir($dir);
    }
});
