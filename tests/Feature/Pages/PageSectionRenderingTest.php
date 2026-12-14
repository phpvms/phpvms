<?php

declare(strict_types=1);

use App\Models\News;
use App\Models\Page;
use App\Models\PageSection;

require_once __DIR__.'/PageSectionTestSupport.php';
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * One canonical section instance for the rendering tests.
 *
 * @param  array<string, mixed>                                                          $options
 * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}
 */
function renderedSection(string $type, array $options = [], bool $enabled = true): array
{
    return [
        'id'      => (string) Str::uuid(),
        'type'    => $type,
        'enabled' => $enabled,
        'options' => $options,
    ];
}

function useFrontendTheme(string $theme): void
{
    updateSetting('general.theme', $theme);
    Theme::set($theme);
}

/**
 * Markers make the order assertions readable: strpos on plain words is how a
 * reader would check what the browser actually showed.
 *
 * @param array<int, array{id: string, type: string, enabled: bool, options: array<string, mixed>}> $sections
 */
function aPublishedPageWithSections(array $sections, ?string $body = 'LEGACY-BODY-MARK'): Page
{
    $page = Page::factory()->published()->claiming('/about')->create([
        'name' => 'About',
        'body' => $body,
    ]);

    if ($sections !== []) {
        createPageSectionRows($page, $sections, PageSection::STAGE_PUBLISHED);
    }

    return $page;
}

it('renders repeated section types in their saved order on Airside', function (): void {
    $this->withoutVite();
    useFrontendTheme('airside');

    News::factory()->create(['subject' => 'AIR-NEWS-ONE', 'body' => 'Body one', 'created_at' => now()->subDay()]);
    News::factory()->create(['subject' => 'AIR-NEWS-TWO', 'body' => 'Body two', 'created_at' => now()->subDays(2)]);

    aPublishedPageWithSections([
        renderedSection('core.news', ['heading' => 'FIRST-HEADING', 'count' => 1]),
        renderedSection('core.rich-text', ['html' => '<p>MIDDLE-RICH-TEXT</p>']),
        renderedSection('core.news', ['heading' => 'SECOND-HEADING', 'count' => 2]),
    ]);

    $html = (string) $this->get('/about')->assertOk()->getContent();

    expect($html)->toContain('FIRST-HEADING')
        ->and($html)->toContain('MIDDLE-RICH-TEXT')
        ->and($html)->toContain('SECOND-HEADING')
        ->and(strpos($html, 'FIRST-HEADING'))->toBeLessThan(strpos($html, 'MIDDLE-RICH-TEXT'))
        ->and(strpos($html, 'MIDDLE-RICH-TEXT'))->toBeLessThan(strpos($html, 'SECOND-HEADING'))
        ->and($html)->not->toContain('LEGACY-BODY-MARK');
});

it('renders repeated section types in their saved order on Seven', function (): void {
    useFrontendTheme('seven');

    News::factory()->create(['subject' => 'SEVEN-NEWS-ITEM', 'body' => 'Body', 'created_at' => now()->subDay()]);

    aPublishedPageWithSections([
        renderedSection('core.rich-text', ['html' => '<p>SEVEN-RICH-TEXT</p>']),
        renderedSection('core.news', ['heading' => 'SEVEN-HEADING', 'count' => 1]),
    ]);

    $html = (string) $this->get('/about')->assertOk()->getContent();

    expect($html)->toContain('SEVEN-RICH-TEXT')
        ->and($html)->toContain('SEVEN-HEADING')
        ->and(strpos($html, 'SEVEN-RICH-TEXT'))->toBeLessThan(strpos($html, 'SEVEN-HEADING'))
        ->and($html)->not->toContain('LEGACY-BODY-MARK');
});

it('falls back to the legacy body when the page has no section rows', function (): void {
    useFrontendTheme('seven');

    aPublishedPageWithSections([], 'LEGACY-BODY-MARK');

    $html = (string) $this->get('/about')->assertOk()->getContent();

    expect($html)->toContain('LEGACY-BODY-MARK')
        ->and($html)->not->toContain('data-page-section');
});

it('renders no sections when there are no rows and no body', function (): void {
    useFrontendTheme('seven');

    aPublishedPageWithSections([], null);

    $html = (string) $this->get('/about')->assertOk()->getContent();

    expect($html)->not->toContain('data-page-section')
        ->and($html)->not->toContain('data-page-body');
});

it('skips hidden and unavailable sections without loading their data', function (): void {
    useFrontendTheme('seven');

    aPublishedPageWithSections([
        renderedSection('core.news', ['heading' => 'HIDDEN-NEWS', 'count' => 1], false),
        renderedSection('core.vanished'),
        renderedSection('core.rich-text', ['html' => '<p>VISIBLE-SECTION</p>']),
    ]);

    $queries = [];
    DB::listen(function ($query) use (&$queries): void {
        $queries[] = $query->sql;
    });

    $html = (string) $this->get('/about')->assertOk()->getContent();

    expect($html)->toContain('VISIBLE-SECTION')
        ->and($html)->not->toContain('HIDDEN-NEWS')
        // A disabled feed performs no news query at all.
        ->and(collect($queries)->filter(fn (string $sql): bool => str_contains($sql, 'from "news"') || str_contains($sql, 'from `news`'))->all())->toBe([]);
});

it('shows a new news item on the next public request without republishing', function (): void {
    useFrontendTheme('seven');

    $page = aPublishedPageWithSections([
        renderedSection('core.news', ['heading' => 'LIVE-NEWS', 'count' => 3]),
    ]);

    News::factory()->create(['subject' => 'FIRST-ITEM', 'body' => 'First body', 'created_at' => now()->subDay()]);

    $this->get('/about')->assertOk()->assertSee('FIRST-ITEM')->assertDontSee('SECOND-ITEM');

    News::factory()->create(['subject' => 'SECOND-ITEM', 'body' => 'Second body', 'created_at' => now()]);

    $this->get('/about')->assertOk()->assertSee('SECOND-ITEM');

    expect($page->refresh()->publishedSections()->count())->toBe(1)
        ->and($page->revisions()->count())->toBe(0);
});

it('leaves no live wrapper when the news feed is empty', function (): void {
    useFrontendTheme('seven');

    aPublishedPageWithSections([
        renderedSection('core.news', ['heading' => 'QUIET-NEWS', 'count' => 3]),
    ]);

    $html = (string) $this->get('/about')->assertOk()->getContent();

    expect($html)->not->toContain('QUIET-NEWS')
        ->and($html)->not->toContain('data-page-section="core.news"');
});
