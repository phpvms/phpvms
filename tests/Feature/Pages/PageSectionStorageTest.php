<?php

declare(strict_types=1);

use App\Models\Page;
use App\Models\PageRevision;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Build one canonical section instance.
 *
 * @param  array<string, mixed>                                                          $options
 * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}
 */
function sectionInstance(string $type = 'core.news', array $options = ['count' => 3], bool $enabled = true): array
{
    return [
        'id'      => (string) Str::uuid(),
        'type'    => $type,
        'enabled' => $enabled,
        'options' => $options,
    ];
}

it('round trips a null section document on a page', function (): void {
    $page = Page::factory()->create(['draft_sections' => null, 'sections' => null]);

    expect($page->refresh()->draft_sections)->toBeNull()
        ->and($page->sections)->toBeNull();
});

it('keeps an empty section list distinct from no document', function (): void {
    $page = Page::factory()->create(['draft_sections' => [], 'sections' => []]);

    expect($page->refresh()->draft_sections)->toBe([])
        ->and($page->sections)->toBe([]);
});

it('keeps the draft and published documents independent', function (): void {
    $draft = [sectionInstance('core.rich-text', ['html' => '<p>Draft</p>']), sectionInstance()];
    $published = [sectionInstance('core.news', ['heading' => 'Live', 'count' => 1])];

    $page = Page::factory()->create(['draft_sections' => $draft, 'sections' => $published]);

    $page->refresh()->forceFill(['draft_sections' => array_reverse($draft)])->save();
    $page->refresh();

    expect($page->draft_sections)->toBe(array_reverse($draft))
        ->and($page->sections)->toBe($published);
});

it('preserves an ordered list of sections on a page', function (): void {
    $first = sectionInstance('core.news', ['count' => 2]);
    $second = sectionInstance('core.news', ['count' => 5], false);

    $page = Page::factory()->create(['draft_sections' => [$first, $second]]);

    expect($page->refresh()->draft_sections)->toBe([$first, $second]);
});

it('keeps a legacy body-only row readable with no section document', function (): void {
    $page = Page::factory()->published()->create(['body' => 'Legacy copy', 'draft_body' => '<p>Legacy copy</p>']);

    expect($page->refresh()->body)->toBe('Legacy copy')
        ->and($page->draft_sections)->toBeNull()
        ->and($page->sections)->toBeNull();
});

it('round trips a null, empty and ordered section document on a revision', function (): void {
    $page = Page::factory()->create();

    $legacy = PageRevision::factory()->for($page)->create(['body' => 'Old body', 'sections' => null]);
    $empty = PageRevision::factory()->for($page)->create(['body' => null, 'sections' => []]);
    $ordered = [sectionInstance(), sectionInstance('core.rich-text', ['html' => '<p>Hi</p>']), sectionInstance('core.news', ['count' => 7], false)];
    $full = PageRevision::factory()->for($page)->create(['body' => null, 'sections' => $ordered]);

    expect($legacy->refresh()->sections)->toBeNull()
        ->and($empty->refresh()->sections)->toBe([])
        ->and($full->refresh()->sections)->toBe($ordered);
});

it('drops the section columns again on rollback', function (): void {
    $migration = require database_path('migrations/2026_12_13_000001_add_page_sections.php');

    $migration->down();

    expect(Schema::hasColumn('pages', 'draft_sections'))->toBeFalse()
        ->and(Schema::hasColumn('pages', 'sections'))->toBeFalse()
        ->and(Schema::hasColumn('page_revisions', 'sections'))->toBeFalse();

    $migration->up();

    expect(Schema::hasColumn('pages', 'draft_sections'))->toBeTrue()
        ->and(Schema::hasColumn('pages', 'sections'))->toBeTrue()
        ->and(Schema::hasColumn('page_revisions', 'sections'))->toBeTrue();
});
