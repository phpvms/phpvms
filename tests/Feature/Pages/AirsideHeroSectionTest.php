<?php

declare(strict_types=1);

use App\Features\Pages\Sections\SectionRegistry;
use App\Features\Pages\Sections\SectionType;
use App\Filament\Resources\Pages\Schemas\SectionFormState;
use App\Models\Page;
use App\Models\PageSection;
use Filament\Forms\Components\Textarea;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Str;

require_once __DIR__.'/PageSectionTestSupport.php';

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

    $page = Page::factory()->published()->claiming('/hero-page')->create(['body' => null]);

    createPageSectionRows($page, [[
        'type'    => 'airside.hero',
        'options' => [
            'title'   => 'HERO-ON-AIRSIDE',
            'text'    => 'Hero text',
            'buttons' => [['label' => 'Join', 'url' => '/register', 'style' => 'primary']],
        ],
    ]], PageSection::STAGE_PUBLISHED);

    useHeroTheme('airside');
    $this->get('/hero-page')->assertOk()->assertSee('HERO-ON-AIRSIDE');

    useHeroTheme('seven');
    $this->get('/hero-page')->assertOk()->assertDontSee('HERO-ON-AIRSIDE');
});

// ─── Stock home hero parity ───────────────────────────────────────────────────

it('offers an eyebrow and a multi-line HTML title', function (): void {
    useHeroTheme('airside');

    $type = airsideHero();
    $fields = collect($type->fields())->keyBy(fn ($field): string => $field->getName());

    expect($fields->keys()->all())->toBe(['eyebrow', 'title', 'text', 'buttons'])
        ->and($fields['title'])->toBeInstanceOf(Textarea::class)
        ->and($fields['text'])->toBeInstanceOf(Textarea::class);
});

it('renders the eyebrow and the HTML title and text unescaped', function (): void {
    useHeroTheme('airside');

    $type = airsideHero();

    $data = $type->renderData($type->normalizeOptions([
        'eyebrow' => 'Now hiring pilots',
        'title'   => 'Your next flight<br><span>starts here.</span>',
        'text'    => 'A virtual airline with <strong>a real schedule</strong>.',
        'buttons' => [
            ['label' => 'Join the crew', 'url' => '/register', 'style' => 'primary'],
            ['label' => 'Explore our routes', 'url' => '/flights', 'style' => 'secondary'],
        ],
    ]), false);

    $html = view($type->view(), $data)->render();

    expect($html)->toContain('vms-landing-eyebrow')
        ->and($html)->toContain('Now hiring pilots')
        ->and($html)->toContain('vms-landing-title')
        ->and($html)->toContain('Your next flight<br><span>starts here.</span>')
        ->and($html)->toContain('vms-landing-lead')
        ->and($html)->toContain('<strong>a real schedule</strong>')
        ->and($html)->toContain('vms-landing-actions')
        ->and($html)->toContain('href="/register"')
        ->and($html)->toContain('href="/flights"');
});

it('rebuilds the stock Airside home hero with the same markup and classes', function (): void {
    useHeroTheme('airside');

    $type = airsideHero();

    $data = $type->renderData($type->normalizeOptions([
        'eyebrow' => 'Now hiring pilots',
        'title'   => 'Your next flight<br><span>starts here.</span>',
        'text'    => 'A virtual airline with a real schedule, a growing fleet and a crew to fly with.',
        'buttons' => [
            ['label' => 'Join the crew', 'url' => '/register', 'style' => 'primary'],
            ['label' => 'Explore our routes', 'url' => '/flights', 'style' => 'secondary'],
        ],
    ]), false);

    $section = view($type->view(), $data)->render();

    $stock = view('home');
    $stockHero = Str::before(Str::after($stock->render(), '<section class="vms-landing-hero"'), '</section>');

    foreach ([
        'vms-landing-hero',
        'vms-landing-hero-art',
        'vms-landing-hero-body',
        'vms-landing-eyebrow',
        'vms-landing-title',
        'vms-landing-lead',
        'vms-landing-actions',
        'vms-pill--dark',
        'vms-pill--light',
        'vms-pill--lg',
    ] as $class) {
        expect($stockHero)->toContain($class)
            ->and($section)->toContain($class);
    }

    // The second line's accent is a <span> inside the title, which the theme's
    // own `.vms-landing-title span` rule styles — the same as the stock hero.
    expect($stockHero)->toContain('<span>starts here.</span>')
        ->and($section)->toContain('<span>starts here.</span>');
});

it('renders each hero button style with the stock pill classes', function (): void {
    useHeroTheme('airside');

    $type = airsideHero();

    $data = $type->renderData($type->normalizeOptions([
        'title'   => 'Title',
        'buttons' => [
            ['label' => 'Primary action', 'url' => '/primary', 'style' => 'primary'],
            ['label' => 'Secondary action', 'url' => '/secondary', 'style' => 'secondary'],
        ],
    ]), false);

    $html = view($type->view(), $data)->render();

    $dom = new DOMDocument();
    @$dom->loadHTML($html);

    $classes = [];

    foreach ($dom->getElementsByTagName('a') as $anchor) {
        $classes[trim($anchor->textContent)] = preg_split('/\s+/', trim($anchor->getAttribute('class'))) ?: [];
    }

    expect($classes['Primary action'] ?? [])->toContain('vms-pill', 'vms-pill--dark', 'vms-pill--lg')
        ->and($classes['Primary action'] ?? [])->not->toContain('vms-pill--light')
        ->and($classes['Secondary action'] ?? [])->toContain('vms-pill', 'vms-pill--light', 'vms-pill--lg')
        ->and($classes['Secondary action'] ?? [])->not->toContain('vms-pill--dark');
});

it('styles the hero pills with unlayered rules so the button colour utilities cannot win', function (): void {
    $css = (string) file_get_contents(base_path('modules/phpvms-airside-theme/resources/css/airside.css'));

    // Comments carry no braces; stripping them keeps the depth count honest.
    $css = (string) preg_replace('/\/\*.*?\*\//s', '', $css);

    foreach (['.vms-landing-hero .vms-pill--dark {', '.vms-landing-hero .vms-pill--light {'] as $selector) {
        $offset = strpos($css, $selector);

        expect($offset)->not->toBeFalse()
            ->and(braceDepthAt($css, (int) $offset))->toBe(0);
    }

    expect($css)->toContain('background-color: var(--vms-hero-ink)')
        ->and($css)->toContain('color: var(--vms-hero-button-ink)')
        ->and($css)->toContain('color-mix(in srgb, var(--vms-hero-ink) 14%, transparent)');
});

/**
 * How many blocks enclose $offset in a stylesheet: 0 means the rule is not
 * inside a @layer (or any other block), so it outranks every layered rule.
 */
function braceDepthAt(string $css, int $offset): int
{
    return substr_count(substr($css, 0, $offset), '{') - substr_count(substr($css, 0, $offset), '}');
}
