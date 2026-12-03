<?php

declare(strict_types=1);

use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Role;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Str;
use Livewire\Livewire;

/**
 * Signing in to the admin panel (VMS-143): it has no login of its own, so guests go
 * through the site's login, with its two-factor challenge and passkeys, and back to the
 * panel. Admins can also reset a pilot's factors.
 */

/**
 * A user the admin panel lets in (Role::superAdminName(), which the test database lacks).
 */
function panelAdmin(): User
{
    Role::findOrCreate(Role::superAdminName(), 'web');

    return User::factory()->create()->assignRole(Role::superAdminName());
}

test('a guest opening the panel is sent to the site login and back afterwards', function (): void {
    $admin = panelAdmin();

    $this->get('/admin/pireps')->assertRedirect(route('login'));

    $this->post('/login', ['email' => $admin->email, 'password' => 'secret'])
        ->assertRedirect('/admin/pireps');
});

test('/admin/login sends guests to the site login, then into the panel', function (): void {
    $admin = panelAdmin();

    $this->get('/admin/login')->assertRedirect(route('login'));

    expect(session('url.intended'))->toBe(Filament::getPanel('admin')->getUrl());

    $this->post('/login', ['email' => $admin->email, 'password' => 'secret'])
        ->assertRedirect(Filament::getPanel('admin')->getUrl());
});

test('/admin/login keeps a page the guest was already headed to', function (): void {
    $this->get('/admin/pireps');
    $this->get('/admin/login')->assertRedirect(route('login'));

    expect(session('url.intended'))->toEndWith('/admin/pireps');
});

test('/admin/login sends a signed-in user straight to the panel', function (): void {
    $this->actingAs(panelAdmin())
        ->get('/admin/login')
        ->assertRedirect(Filament::getPanel('admin')->getUrl());
});

test('an admin with two-factor answers the challenge before reaching the panel', function (): void {
    $admin = panelAdmin();
    $secret = enableTwoFactor($admin);

    $this->get('/admin/login');
    $this->post('/login', ['email' => $admin->email, 'password' => 'secret'])
        ->assertRedirect(route('two-factor.login'));

    $this->assertGuest();

    $this->post(route('two-factor.login.store'), ['code' => twoFactorCode($secret)])
        ->assertRedirect(Filament::getPanel('admin')->getUrl());

    $this->assertAuthenticatedAs($admin);
});

test('a passkey sign-in started from the panel answers with the panel as its redirect', function (): void {
    updateSetting('authentication.passkeys_enabled', true);

    $this->get('/admin/login');

    $this->get('/login')
        ->assertOk()
        ->assertSee('data-passkey-login', escape: false);

    expect(redirect()->intended('/dashboard')->getTargetUrl())->toBe(Filament::getPanel('admin')->getUrl());
});

test("an admin resets a pilot's two-factor and passkeys", function (): void {
    $this->actingAs(createAdminUser());
    $pilot = User::factory()->create();
    enableTwoFactor($pilot);
    $pilot->passkeys()->create(['name' => 'Phone', 'credential_id' => Str::random(32), 'credential' => []]);

    Livewire::test(EditUser::class, ['record' => $pilot->id])
        ->assertActionVisible('resetSignInFactors')
        ->callAction('resetSignInFactors')
        ->assertNotified();

    $pilot->refresh();
    expect($pilot->two_factor_secret)->toBeNull()
        ->and($pilot->two_factor_confirmed_at)->toBeNull()
        ->and($pilot->passkeys()->count())->toBe(0);

    Livewire::test(EditUser::class, ['record' => $pilot->id])
        ->assertActionHidden('resetSignInFactors');
});
