<?php

declare(strict_types=1);

require_once __DIR__.'/Support.php';

use App\Features\Themes\ThemeOutput;
use App\Filament\Pages\Theme as ThemePage;
use App\Models\GlobalSlot;
use App\Models\Permission;
use App\Models\ThemeSetting;
use App\Models\User;
use Filament\Facades\Filament;
use Igaster\LaravelTheme\Facades\Theme;
use Igaster\LaravelTheme\Theme as ThemeDefinition;

use function Pest\Livewire\livewire;

it('shows the tabs airside registers on the Theme page', function (): void {
    Filament::setCurrentPanel('admin');
    updateSetting('general.theme', 'airside');

    $admin = User::factory()->create();
    foreach (['view:theme', 'edit:theme'] as $name) {
        Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        $admin->givePermissionTo($name);
    }

    $this->actingAs($admin->fresh());

    $head = app(ThemeOutput::class)->head('airside');
    $page = livewire(ThemePage::class)
        ->assertFormSet(['layout' => 'sidebar', 'color_scheme' => 'phpvms'])
        ->assertSee('--color-primary-500: #067ec1')
        ->call('save')
        ->assertHasNoFormErrors();

    expect($page->get('data.custom_css'))->toContain('--vms-radius-xl: 28px', '--font-serif:', '.dark {')
        ->and(ThemeSetting::query()->where('theme', 'airside')->whereIn('name', ['custom_css', 'color_scheme'])->count())->toBe(0)
        ->and(app(ThemeOutput::class)->head('airside'))->toBe($head);

    $css = file_get_contents(base_path('modules/phpvms-airside-theme/resources/css/airside.css'));
    preg_match_all('/--color-(?:primary|secondary|dark)-\d+: [^;]+;/', $css, $palette);
    expect($palette[0])->toHaveCount(33)
        ->and($page->get('schemeCss'))->toContain(...$palette[0]);

    $page
        ->set('data.color_scheme', 'nuxt-ui')
        ->assertSee('--color-primary-500: #00c46b')
        ->fillForm(['layout' => 'bogus'])
        ->call('save')
        ->assertHasFormErrors(['layout']);

    expect(array_keys($page->get('data')))->toContain('color_scheme', 'custom_css', 'header', 'footer', 'layout');
});

it('emits a global head row inside head for airside and for a child theme', function (): void {
    $user = useAirside();
    $this->withoutVite();
    new ThemeDefinition('airside-child', null, 'seven', Theme::find('airside'));
    GlobalSlot::factory()->create(['value' => '<meta name="global-probe" content="1">']);

    foreach (['airside', 'airside-child'] as $name) {
        Theme::set($name);
        app()->forgetScopedInstances();

        $html = $this->actingAs($user)->get('/airside-probe/pilot')->getContent();

        expect(strpos($html, 'name="global-probe"'))->toBeInt()
            ->toBeLessThan(strpos($html, '</head>'));
    }
});

it('takes every airside colour from the scheme tokens, outside the @theme build fallback and the hero tokens', function (): void {
    $dir = base_path('modules/phpvms-airside-theme/resources/css');
    $airside = preg_replace('/@theme\s*\{[^}]*\}/', '', file_get_contents($dir.'/airside.css'));
    // The home hero keeps its own colours, so only its --vms-hero-* defaults may be literal.
    $tokens = preg_replace('/^\s*--vms-hero-[a-z-]+:\s*#[0-9a-f]{6};$/mi', '', file_get_contents($dir.'/token-defaults.css'), -1, $heroDefaults);
    expect($heroDefaults)->toBe(6);

    foreach ([$airside, $tokens] as $css) {
        expect($css)->not->toMatch('/#[0-9a-f]{3,8}\b|rgba?\(/i');
    }
});

it('takes the home hero art colours from CSS, not the SVG', function (): void {
    $art = file_get_contents(base_path('modules/phpvms-airside-theme/resources/views/components/landing-hero-art.blade.php'));

    expect($art)->not->toMatch('/#[0-9a-f]{3,8}\b/i');
});
