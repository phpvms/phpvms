<?php

declare(strict_types=1);

use App\Features\Themes\ThemeFields;
use App\Features\Themes\ThemeOptions;
use App\Filament\Pages\Theme as ThemePage;
use App\Models\Permission;
use App\Models\User;
use Filament\Facades\Filament;
use Igaster\LaravelTheme\Facades\Theme;

use function Pest\Livewire\livewire;

beforeEach(function (): void {
    updateSetting('general.theme', 'seven');
    Theme::set('seven');
    $this->withoutVite();
});

it('registers the hide branding option for seven, off by default', function (): void {
    expect(app(ThemeOptions::class)->defaults('seven'))
        ->toHaveKey('hide_branding')
        ->and(app(ThemeOptions::class)->defaults('seven')['hide_branding']['default'])->toBeFalse();
});

it('shows the seven options on the Theme page when seven is active', function (): void {
    Filament::setCurrentPanel('admin');
    $user = User::factory()->create();
    foreach (['view:theme', 'edit:theme'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        $user->givePermissionTo($name);
    }

    $this->actingAs($user->fresh());

    livewire(ThemePage::class)
        ->assertFormSet(['theme' => 'seven', 'hide_branding' => false])
        ->assertSee(__('filament.theme_hide_branding'));
});

it('shows Powered by phpVMS in the seven login footer by default', function (): void {
    $this->get('/login')->assertOk()->assertSee('Powered by');
});

it('hides Powered by phpVMS in the seven login footer when the option is on', function (): void {
    app(ThemeFields::class)->set('seven', 'hide_branding', true);

    $this->get('/login')->assertOk()->assertDontSee('Powered by');
});
