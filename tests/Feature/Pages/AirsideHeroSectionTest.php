<?php

declare(strict_types=1);

use App\Features\Pages\Sections\SectionRegistry;
use App\Features\Pages\Sections\SectionType;
use App\Filament\Resources\Pages\Schemas\SectionFormState;
use App\Models\Page;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Str;

/**
 * @param  array<string, mixed>                                                          $options
 * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}
 */
function heroSectionInstance(array $options): array
{
    return [
        'id'      => (string) Str::uuid(),
        'type'    => 'airside.hero',
        'enabled' => true,
        'options' => $options,
    ];
}

function useHeroTheme(string $theme): void
{
    updateSetting('general.theme', $theme);
    Theme::set($theme);
}

function airsideHero(): SectionType
{
    $type = app(SectionRegistry::class)->find('airside.hero');

    if (!$type instanceof SectionType) {
        throw new RuntimeException('airside.hero is not registered.');
    }

    return $type;
}

it('registers the Airside section types and the hero in the builder', function (): void {
    useHeroTheme('airside');

    $registry = app(SectionRegistry::class);

    expect($registry->has('core.rich-text'))->toBeTrue()
        ->and($registry->has('core.news'))->toBeTrue()
        ->and($registry->has('airside.hero'))->toBeTrue();

    $blocks = collect(SectionFormState::blocks())
        ->map(fn ($block): string => $block->getName())
        ->all();

    expect($blocks)->toContain(SectionFormState::blockName('airside.hero'));
});

it('renders the hero title, text and buttons', function (): void {
    useHeroTheme('airside');

    $type = airsideHero();

    $data = $type->renderData($type->normalizeOptions([
        'title'   => 'Fly with us',
        'text'    => 'A virtual airline with a real schedule.',
        'buttons' => [
            ['label' => 'Join the crew', 'url' => '/register', 'style' => 'primary'],
            ['label' => 'Explore routes', 'url' => '/flights', 'style' => 'secondary'],
        ],
    ]), false);

    $html = view($type->view(), $data)->render();

    expect($html)->toContain('Fly with us')
        ->and($html)->toContain('A virtual airline with a real schedule.')
        ->and($html)->toContain('href="/register"')
        ->and($html)->toContain('Join the crew')
        ->and($html)->toContain('href="/flights"')
        ->and($html)->toContain('Explore routes')
        ->and($html)->toContain('vms-pill--dark')
        ->and($html)->toContain('vms-pill--light')
        // The hero sits in the home hero's own shell, tokens and all.
        ->and($html)->toContain('vms-landing-hero')
        ->and($html)->toContain('vms-landing-title');
});

it('flattens repeater rows and drops empty buttons', function (): void {
    useHeroTheme('airside');

    $type = airsideHero();
    $normalized = $type->normalizeOptions([
        'title'   => 'Title',
        'text'    => 'Text',
        'buttons' => [
            'row-a' => ['label' => 'One', 'url' => '/one', 'style' => 'primary'],
            'row-b' => ['label' => '', 'url' => '/empty', 'style' => 'secondary'],
            'row-c' => ['label' => 'Two', 'url' => '/two', 'style' => 'secondary'],
        ],
    ]);

    expect(array_column($normalized['buttons'], 'label'))->toBe(['One', 'Two'])
        ->and(array_keys($normalized['buttons']))->toBe([0, 1]);
});

it('offers the hero only while Airside is the active theme', function (): void {
    useHeroTheme('airside');
    expect(app(SectionRegistry::class)->has('airside.hero'))->toBeTrue();

    useHeroTheme('seven');

    expect(app(SectionRegistry::class)->has('airside.hero'))->toBeFalse()
        // Core keeps its own types for every theme.
        ->and(app(SectionRegistry::class)->has('core.rich-text'))->toBeTrue()
        ->and(app(SectionRegistry::class)->has('core.news'))->toBeTrue();
});

it('renders a hero on the page under Airside and skips it under Seven', function (): void {
    $this->withoutVite();

    Page::factory()->published()->claiming('/hero-page')->create([
        'body'     => null,
        'sections' => [heroSectionInstance([
            'title'   => 'HERO-ON-AIRSIDE',
            'text'    => 'Hero text',
            'buttons' => [['label' => 'Join', 'url' => '/register', 'style' => 'primary']],
        ])],
    ]);

    useHeroTheme('airside');
    $this->get('/hero-page')->assertOk()->assertSee('HERO-ON-AIRSIDE');

    useHeroTheme('seven');
    $this->get('/hero-page')->assertOk()->assertDontSee('HERO-ON-AIRSIDE');
});
