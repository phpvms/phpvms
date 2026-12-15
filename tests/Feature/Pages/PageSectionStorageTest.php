<?php

declare(strict_types=1);

use App\Models\Page;
use App\Models\PageRevision;
use App\Models\PageSection;
use App\Models\User;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

require_once __DIR__.'/PageSectionTestSupport.php';

/**
 * @param  array<string, mixed>                                                          $options
 * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}
 */
function storedSection(string $type = 'core.news', array $options = ['count' => 3], bool $enabled = true): array
{
    return [
        'id'      => (string) Str::uuid(),
        'type'    => $type,
        'enabled' => $enabled,
        'options' => $options,
    ];
}

it('creates the page_sections table and adds no section columns to pages or page_revisions', function (): void {
    $migration = require database_path('migrations/2026_12_13_000001_add_page_sections.php');

    $migration->down();

    expect(Schema::hasTable('page_sections'))->toBeFalse()
        ->and(Schema::hasColumn('pages', 'draft_sections'))->toBeFalse()
        ->and(Schema::hasColumn('pages', 'sections'))->toBeFalse()
        ->and(Schema::hasColumn('page_revisions', 'sections'))->toBeFalse();

    $migration->up();

    expect(Schema::hasTable('page_sections'))->toBeTrue()
        ->and(Schema::hasColumn('pages', 'draft_sections'))->toBeFalse()
        ->and(Schema::hasColumn('pages', 'sections'))->toBeFalse()
        ->and(Schema::hasColumn('page_revisions', 'sections'))->toBeFalse();
});

it('keeps the draft, published and revision rows independent', function (): void {
    $page = Page::factory()->create(['draft_body' => null]);

    $draft = [storedSection('core.rich-text', ['html' => '<p>Draft</p>']), storedSection()];
    $published = [storedSection('core.news', ['heading' => 'Live', 'count' => 1])];

    createPageSectionRows($page, $published, PageSection::STAGE_PUBLISHED);
    createPageSectionRows($page, $draft, PageSection::STAGE_DRAFT);

    $fresh = Page::findOrFail($page->id);

    expect(pageSectionContent($fresh->draftSections()->get()))->toEqual([
        ['type' => 'core.rich-text', 'enabled' => true, 'sort_order' => 0, 'options' => ['html' => '<p>Draft</p>']],
        ['type' => 'core.news', 'enabled' => true, 'sort_order' => 1, 'options' => ['count' => 3]],
    ])
        ->and(pageSectionContent($fresh->publishedSections()->get()))->toEqual([
            ['type' => 'core.news', 'enabled' => true, 'sort_order' => 0, 'options' => ['heading' => 'Live', 'count' => 1]],
        ]);

    // Editing the draft leaves the published rows alone.
    $fresh->draftSections()->firstOrFail()->update(['options' => ['html' => '<p>Changed</p>']]);

    expect($fresh->refresh()->draftSections()->firstOrFail()->options)->toBe(['html' => '<p>Changed</p>'])
        ->and($fresh->publishedSections()->firstOrFail()->options)->toBe(['heading' => 'Live', 'count' => 1]);
});

it('preserves the order, enabled flag and option key order on reload', function (): void {
    $page = Page::factory()->create(['draft_body' => null]);

    createPageSectionRows($page, [
        storedSection('core.news', ['heading' => 'Dispatches', 'count' => 4]),
        storedSection('core.news', ['heading' => 'Second', 'count' => 2], false),
    ]);

    $rows = Page::findOrFail($page->id)->draftSections()->get();

    expect($rows->pluck('sort_order')->all())->toBe([0, 1])
        ->and($rows->pluck('enabled')->all())->toBe([true, false])
        ->and(array_keys($rows->first()->options))->toBe(['heading', 'count'])
        ->and($rows->first()->options)->toBe(['heading' => 'Dispatches', 'count' => 4]);
});

it('keeps a legacy body-only row with no section rows', function (): void {
    $page = Page::factory()->published()->create(['body' => 'Legacy copy', 'draft_body' => '<p>Legacy copy</p>']);
    $fresh = Page::findOrFail($page->id);

    expect($fresh->body)->toBe('Legacy copy')
        ->and($fresh->draftSections()->count())->toBe(0)
        ->and($fresh->publishedSections()->count())->toBe(0);
});

it('keeps one revision\u2019s rows tied to that revision only', function (): void {
    $page = Page::factory()->create(['draft_body' => null]);
    $author = User::factory()->create();

    $firstRevision = PageRevision::factory()->for($page)->create(['body' => 'First', 'published_by' => $author->id]);
    $secondRevision = PageRevision::factory()->for($page)->create(['body' => 'Second']);

    $ordered = [
        storedSection(),
        storedSection('core.rich-text', ['html' => '<p>Hi</p>']),
        storedSection('core.news', ['count' => 7], false),
    ];

    createPageSectionRows($page, [$ordered[0]], PageSection::STAGE_REVISION, $firstRevision);
    createPageSectionRows($page, $ordered, PageSection::STAGE_REVISION, $secondRevision);

    expect($firstRevision->sections()->count())->toBe(1)
        ->and(pageRevisionSectionDocument($secondRevision))->toHaveCount(3)
        ->and(pageRevisionSectionDocument($secondRevision)[2]['options'])->toBe(['count' => 7])
        ->and($secondRevision->sections()->pluck('enabled')->all())->toBe([true, true, false]);
});
