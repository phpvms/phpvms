<?php

declare(strict_types=1);

use App\Models\Page;
use App\Models\PageRevision;
use App\Models\PageSection;
use App\Services\PageService;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

require_once __DIR__.'/PageSectionTestSupport.php';

/**
 * @param array<string, mixed> $options
 */
function tableSectionRow(Page $page, array $options, int $sortOrder = 0, string $stage = PageSection::STAGE_DRAFT, string $type = 'core.news', bool $enabled = true, ?PageRevision $revision = null): PageSection
{
    return PageSection::create([
        'id'               => (string) Str::uuid(),
        'page_id'          => $page->id,
        'page_revision_id' => $revision?->id,
        'stage'            => $stage,
        'type'             => $type,
        'enabled'          => $enabled,
        'sort_order'       => $sortOrder,
        'options'          => $options,
    ]);
}

function useTableTestTheme(string $theme): void
{
    updateSetting('general.theme', $theme);
    Theme::set($theme);
}

it('creates the page_sections table and adds no json columns to pages or page_revisions', function (): void {
    expect(Schema::hasTable('page_sections'))->toBeTrue()
        ->and(Schema::hasColumns('page_sections', [
            'id', 'page_id', 'page_revision_id', 'stage', 'type', 'enabled', 'sort_order', 'options', 'created_at', 'updated_at',
        ]))->toBeTrue()
        ->and(Schema::hasColumn('pages', 'draft_sections'))->toBeFalse()
        ->and(Schema::hasColumn('pages', 'sections'))->toBeFalse()
        ->and(Schema::hasColumn('page_revisions', 'sections'))->toBeFalse();

    // The FK columns match their parent keys exactly (pages.id and
    // page_revisions.id are bigIncrements / unsignedBigInteger).
    expect(Schema::getColumnType('page_sections', 'page_id'))
        ->toBe(Schema::getColumnType('pages', 'id'))
        ->and(Schema::getColumnType('page_sections', 'page_revision_id'))
        ->toBe(Schema::getColumnType('page_revisions', 'id'))
        // Options is long text: HTML or rich text sections can exceed TEXT's 64 KB on MySQL.
        ->and(in_array(Schema::getColumnType('page_sections', 'options'), ['text', 'longtext'], true))->toBeTrue();
});

it('saves draft rows with their order and JSON options and keeps key order on reload', function (): void {
    $page = Page::factory()->create(['draft_body' => null]);

    tableSectionRow($page, ['heading' => 'Dispatches', 'count' => 4], 0, PageSection::STAGE_DRAFT, 'core.news', true);
    tableSectionRow($page, ['html' => '<p>Second</p>'], 1, PageSection::STAGE_DRAFT, 'core.rich-text', false);

    $fresh = Page::findOrFail($page->id);

    // Key order is stable through the database: options is long text holding
    // JSON-encoded values, so MySQL's JSON normalisation never touches it.
    expect(array_keys($fresh->draftSections->first()->options))->toBe(['heading', 'count'])
        ->and($fresh->draftSections->first()->options)->toBe(['heading' => 'Dispatches', 'count' => 4])
        ->and($fresh->draftSections->pluck('type')->all())->toBe(['core.news', 'core.rich-text'])
        ->and($fresh->draftSections->pluck('sort_order')->all())->toBe([0, 1])
        ->and($fresh->draftSections->pluck('enabled')->all())->toBe([true, false]);

    $stored = (string) DB::table('page_sections')->where('page_id', $page->id)->orderBy('sort_order')->value('options');

    expect($stored)->toBe('{"heading":"Dispatches","count":4}');
});

it('publishes copies of the draft rows as published rows and revision rows with new ids', function (): void {
    $page = Page::factory()->create(['draft_body' => null]);

    $draftOne = tableSectionRow($page, ['heading' => 'First', 'count' => 2], 0, PageSection::STAGE_DRAFT, 'core.news', true);
    $draftTwo = tableSectionRow($page, ['heading' => 'Second', 'count' => 5], 1, PageSection::STAGE_DRAFT, 'core.news', false);

    app(PageService::class)->publish($page);
    $page->refresh();

    $draftRows = $page->draftSections()->get();
    $publishedRows = $page->publishedSections()->get();
    $revision = $page->revisions()->firstOrFail();
    $revisionRows = $revision->sections()->get();

    expect($draftRows->pluck('id')->all())->toBe([$draftOne->id, $draftTwo->id])
        ->and($publishedRows)->toHaveCount(2)
        ->and($revisionRows)->toHaveCount(2);

    foreach ([$publishedRows, $revisionRows] as $copy) {
        expect($copy->pluck('stage')->unique()->all())->toHaveCount(1)
            ->and($copy->pluck('type')->all())->toBe(['core.news', 'core.news'])
            ->and($copy->pluck('enabled')->all())->toBe([true, false])
            ->and($copy->pluck('sort_order')->all())->toBe([0, 1])
            ->and($copy->pluck('options')->all())->toEqual([
                ['heading' => 'First', 'count' => 2],
                ['heading' => 'Second', 'count' => 5],
            ])
            // Copies get new ids, never the draft rows' ids.
            ->and($copy->pluck('id')->intersect([$draftOne->id, $draftTwo->id])->all())->toBe([]);
    }

    expect($publishedRows->pluck('stage')->unique()->all())->toBe([PageSection::STAGE_PUBLISHED])
        ->and($publishedRows->pluck('page_revision_id')->filter()->all())->toBe([])
        ->and($revisionRows->pluck('stage')->unique()->all())->toBe([PageSection::STAGE_REVISION])
        ->and($revisionRows->pluck('page_revision_id')->unique()->all())->toBe([$revision->id])
        ->and($revisionRows->pluck('id')->intersect($publishedRows->pluck('id')->all())->all())->toBe([])
        // Every row in the table has its own id.
        ->and(PageSection::query()->count())->toBe(6);
});

it('replaces the published rows with the newest draft document on each publish', function (): void {
    $page = Page::factory()->create(['draft_body' => null]);
    tableSectionRow($page, ['heading' => 'V1', 'count' => 1]);

    app(PageService::class)->publish($page);
    $firstPublished = $page->refresh()->publishedSections()->pluck('id')->all();

    $page->draftSections()->delete();
    tableSectionRow($page, ['heading' => 'V2', 'count' => 2]);
    app(PageService::class)->publish($page->refresh());

    $page->refresh();

    expect($page->publishedSections()->pluck('options')->all())->toEqual([['heading' => 'V2', 'count' => 2]])
        ->and($page->publishedSections()->pluck('id')->all())->not->toBe($firstPublished)
        ->and($page->revisions()->count())->toBe(2);
});

it('snapshots the outgoing published rows before the first revisioned publish', function (): void {
    $page = Page::factory()->published()->create([
        'body'       => null,
        'draft_body' => null,
    ]);

    // A page that was already live with rows but has no revision row for them yet.
    tableSectionRow($page, ['heading' => 'Outgoing', 'count' => 3], 0, PageSection::STAGE_PUBLISHED);
    tableSectionRow($page, ['heading' => 'Incoming', 'count' => 4], 0, PageSection::STAGE_DRAFT);

    app(PageService::class)->publish($page);

    $revisions = $page->refresh()->revisions()->reorder('id')->get();

    expect($revisions)->toHaveCount(2)
        ->and($revisions->first()->published_by)->toBeNull()
        ->and($revisions->first()->sections()->pluck('options')->all())->toEqual([['heading' => 'Outgoing', 'count' => 3]])
        ->and($revisions->last()->sections()->pluck('options')->all())->toEqual([['heading' => 'Incoming', 'count' => 4]]);
});

it('restores a revision by copying its rows over the draft rows', function (): void {
    $page = Page::factory()->create(['draft_body' => null]);
    tableSectionRow($page, ['heading' => 'First', 'count' => 2], 0);
    tableSectionRow($page, ['html' => '<p>First rich</p>'], 1, PageSection::STAGE_DRAFT, 'core.rich-text');
    app(PageService::class)->publish($page);

    $page->refresh()->draftSections()->delete();
    tableSectionRow($page, ['heading' => 'Second', 'count' => 5], 0);
    app(PageService::class)->publish($page->refresh());

    $firstRevision = $page->revisions()->reorder('id')->firstOrFail();
    $revisionRowIds = $firstRevision->sections()->pluck('id')->all();
    $liveIds = $page->publishedSections()->pluck('id')->all();

    app(PageService::class)->restoreRevision($page->refresh(), $firstRevision);
    $page->refresh();

    $restored = $page->draftSections()->get();

    expect($restored)->toHaveCount(2)
        ->and($restored->pluck('type')->all())->toBe(['core.news', 'core.rich-text'])
        ->and($restored->pluck('sort_order')->all())->toBe([0, 1])
        ->and($restored->pluck('options')->all())->toEqual([
            ['heading' => 'First', 'count' => 2],
            ['html' => '<p>First rich</p>'],
        ])
        // Restoring copies the rows: new ids, not the revision rows' ids.
        ->and($restored->pluck('id')->intersect($revisionRowIds)->all())->toBe([])
        ->and($restored->pluck('stage')->unique()->all())->toBe([PageSection::STAGE_DRAFT])
        // The live page did not change.
        ->and($page->publishedSections()->pluck('id')->all())->toBe($liveIds)
        ->and($page->publishedSections()->pluck('options')->all())->toEqual([['heading' => 'Second', 'count' => 5]]);
});

it('keeps using the HTML body for a page with no section rows', function (): void {
    $this->withoutVite();
    useTableTestTheme('seven');

    Page::factory()->published()->claiming('/about')->create([
        'name' => 'About',
        'body' => 'BODY-ONLY-ABOUT',
    ]);

    expect(Page::query()->firstOrFail()->publishedSections()->count())->toBe(0);

    $this->get('/about')->assertOk()->assertSee('BODY-ONLY-ABOUT');
});

it('deletes section rows with their page or revision', function (): void {
    $page = Page::factory()->create(['draft_body' => null]);
    tableSectionRow($page, ['heading' => 'Draft', 'count' => 1]);

    app(PageService::class)->publish($page);
    $revision = $page->refresh()->revisions()->firstOrFail();
    $page->draftSections()->delete();

    expect(PageSection::query()->where('page_id', $page->id)->count())->toBe(2);

    $revision->delete();

    expect(PageSection::query()->where('page_id', $page->id)->where('stage', PageSection::STAGE_REVISION)->count())->toBe(0)
        ->and(PageSection::query()->where('page_id', $page->id)->where('stage', PageSection::STAGE_PUBLISHED)->count())->toBe(1);

    $page->delete();

    expect(PageSection::query()->where('page_id', $page->id)->count())->toBe(0);
});

it('flags unpublished section changes by content, not by row ids or option key order', function (): void {
    $page = Page::factory()->published()->create([
        'body'       => null,
        'draft_body' => null,
    ]);

    createPageSectionRows($page, [
        ['type' => 'core.news', 'options' => ['heading' => 'Live', 'count' => 2]],
    ], PageSection::STAGE_PUBLISHED);

    // A copy of the live rows with a different id and the other option key
    // order is still the same content: nothing unpublished.
    createPageSectionRows($page, [
        ['type' => 'core.news', 'options' => ['count' => 2, 'heading' => 'Live']],
    ], PageSection::STAGE_DRAFT);

    expect($page->refresh()->hasUnpublishedChanges())->toBeFalse();

    // Changing a value is an unpublished change.
    $page->draftSections()->firstOrFail()->update(['options' => ['heading' => 'Edited', 'count' => 2]]);

    expect($page->refresh()->hasUnpublishedChanges())->toBeTrue();

    // Visibility and order are part of the content too.
    $page->draftSections()->firstOrFail()->update(['options' => ['heading' => 'Live', 'count' => 2], 'enabled' => false]);

    expect($page->refresh()->hasUnpublishedChanges())->toBeTrue();

    $page->draftSections()->delete();
    createPageSectionRows($page, [
        ['type' => 'core.news', 'options' => ['heading' => 'Live', 'count' => 2], 'enabled' => false],
        ['type' => 'core.rich-text', 'options' => ['html' => '<p>New</p>']],
    ], PageSection::STAGE_DRAFT);

    expect($page->refresh()->hasUnpublishedChanges())->toBeTrue();
});
