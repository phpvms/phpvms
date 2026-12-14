<?php

declare(strict_types=1);

use App\Enums\PageStatus;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\PageRevision;
use App\Models\PageSection;
use App\Models\User;
use App\Services\PageService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Validation\ValidationException;

require_once __DIR__.'/PageSectionTestSupport.php';

beforeEach(function (): void {
    $this->pages = app(PageService::class);
});

it('leaves the live page alone while the draft changes', function (): void {
    $page = Page::factory()->published()->create(['body' => 'Live copy', 'draft_body' => 'Live copy']);

    $page->forceFill(['draft_body' => 'Work in progress'])->save();

    expect($page->refresh()->body)->toBe('Live copy');
});

it('promotes the draft on publish', function (): void {
    $page = Page::factory()->published()->create(['body' => 'Live copy', 'draft_body' => 'Work in progress']);

    $this->pages->publish($page);

    expect($page->refresh()->body)->toBe('Work in progress')
        ->and($page->status)->toBe(PageStatus::PUBLISHED)
        ->and($page->published_at)->not->toBeNull();
});

it('records a revision for each publish, attributed to whoever published it', function (): void {
    $author = User::factory()->create();
    $page = Page::factory()->create(['draft_body' => 'First']);

    $this->pages->publish($page, $author);

    $page->forceFill(['draft_body' => 'Second'])->save();
    $this->pages->publish($page, $author);

    expect($page->revisions()->count())->toBe(2)
        ->and($page->revisions()->pluck('body')->all())->toBe(['Second', 'First'])
        ->and($page->revisions()->first()->published_by)->toBe($author->id);
});

it('restores a revision to the draft without changing the live page', function (): void {
    $page = Page::factory()->create(['draft_body' => 'First']);
    $this->pages->publish($page);

    $page->forceFill(['draft_body' => 'Second'])->save();
    $this->pages->publish($page);

    /** @var PageRevision $first */
    $first = $page->revisions()->reorder('id')->first();

    $this->pages->restoreRevision($page, $first);

    expect($page->refresh()->draft_body)->toBe('First')
        // Restoring stages the change; it does not ship it.
        ->and($page->body)->toBe('Second');
});

it('serves the earlier content once a restored revision is published', function (): void {
    $page = Page::factory()->create(['draft_body' => 'First']);
    $this->pages->publish($page);
    $page->forceFill(['draft_body' => 'Second'])->save();
    $this->pages->publish($page);

    $this->pages->restoreRevision($page, $page->revisions()->reorder('id')->first());
    $this->pages->publish($page);

    expect($page->refresh()->body)->toBe('First');
});

it('keeps the overwritten version restorable after a last-write-wins collision', function (): void {
    $page = Page::factory()->create(['draft_body' => 'Author A']);
    $this->pages->publish($page);

    // Two editors, no locking: the second save simply wins.
    Page::find($page->id)->forceFill(['draft_body' => 'Author B'])->save();
    $this->pages->publish($page->refresh());

    expect($page->refresh()->body)->toBe('Author B')
        // The point of declaring last-write-wins: recovery still exists.
        ->and($page->revisions()->reorder('id')->first()->body)->toBe('Author A');
});

it('stops answering a path on unpublish but keeps it reserved for that page', function (): void {
    $first = Page::factory()->published()->claiming('/about')->create(['name' => 'Old About']);

    expect($this->pages->pathIsAvailable('/about'))->toBeFalse();

    $this->pages->unpublish($first);

    expect($this->pages->resolve('/about'))->toBeNull()
        ->and($this->pages->pathIsAvailable('/about'))->toBeFalse()
        ->and($this->pages->pathIsAvailable('/about', $first))->toBeTrue();
});

it('treats a path held by a draft as unavailable', function (): void {
    $draft = Page::factory()->claiming('/about')->create();

    expect($this->pages->pathIsAvailable('/about'))->toBeFalse()
        ->and($this->pages->pathIsAvailable('/about', $draft))->toBeTrue();
});

it('refuses to publish a draft whose path a route now owns', function (): void {
    $page = Page::factory()->claiming('/livemap')->create(['draft_body' => 'Mine']);

    expect(fn () => $this->pages->publish($page))->toThrow(ValidationException::class);

    expect($page->refresh()->status)->toBe(PageStatus::DRAFT)
        ->and($page->body)->toBeNull()
        ->and($page->revisions()->count())->toBe(0);
});

it('turns a unique-index violation on save into a path validation error', function (): void {
    Page::factory()->claiming('/about')->create();
    $page = Page::factory()->create();

    try {
        $page->forceFill(['path' => '/about'])->save();
    } catch (UniqueConstraintViolationException $uniqueConstraintViolationException) {
        expect($this->pages->isPathViolation($uniqueConstraintViolationException))->toBeTrue()
            ->and($this->pages->toPathValidationException($uniqueConstraintViolationException))->toBeInstanceOf(ValidationException::class);

        return;
    }

    $this->fail('Expected a unique violation.');
});

it('treats a path claimed by a registered route as unavailable', function (): void {
    expect($this->pages->pathIsAvailable('/livemap'))->toBeFalse()
        ->and($this->pages->pathIsAvailable('/pilots'))->toBeFalse()
        // Nothing answers this one.
        ->and($this->pages->pathIsAvailable('/marketing-landing'))->toBeTrue();
});

it('allows the root to be claimed even though a route answers it', function (): void {
    expect($this->pages->pathIsReserved('/'))->toBeFalse()
        ->and($this->pages->pathIsAvailable('/'))->toBeTrue();
});

it('lets a page keep its own path when saved again', function (): void {
    $page = Page::factory()->published()->claiming('/about')->create();

    expect($this->pages->pathIsAvailable('/about', $page))->toBeTrue()
        ->and($this->pages->pathIsAvailable('/about'))->toBeFalse();
});

it('normalises a path so one URL cannot be claimed three ways', function (): void {
    expect(Page::normalisePath('about'))->toBe('/about')
        ->and(Page::normalisePath('/about/'))->toBe('/about')
        ->and(Page::normalisePath('  /about  '))->toBe('/about')
        ->and(Page::normalisePath(''))->toBe('/')
        ->and(Page::normalisePath('/'))->toBe('/');
});

it('removes navigation items when their page is deleted', function (): void {
    $page = Page::factory()->create();
    $item = NavigationItem::factory()->forPage($page)->create();

    $page->delete();

    expect(NavigationItem::whereKey($item->id)->exists())->toBeFalse();
});

it('reports a draft status before the model has ever been reloaded', function (): void {
    // The column default only applies on insert, so without a model-level
    // default `$page->status` was null on a fresh instance.
    expect((new Page())->status)->toBe(PageStatus::DRAFT)
        ->and(Page::factory()->create()->status)->toBe(PageStatus::DRAFT);
});

it('retains a migrated page body as a revision on its first publish', function (): void {
    $page = Page::factory()->published()->create(['body' => 'Original body', 'draft_body' => 'Replacement']);

    expect($page->revisions()->count())->toBe(0);

    $this->pages->publish($page);

    $original = $page->revisions()->where('body', 'Original body')->first();

    expect($page->refresh()->body)->toBe('Replacement')
        ->and($original)->not->toBeNull()
        ->and($original->published_by)->toBeNull();

    $this->pages->restoreRevision($page, $original);

    expect($page->refresh()->draft_body)->toBe('Original body');
});

it('does not duplicate a revision that already holds the outgoing body', function (): void {
    $page = Page::factory()->create(['draft_body' => 'First']);
    $this->pages->publish($page);
    $page->forceFill(['draft_body' => 'Second'])->save();
    $this->pages->publish($page);

    expect($page->revisions()->count())->toBe(2);
});

it('cannot reach a state where a draft holds a path a live page claims', function (): void {
    Page::factory()->published()->claiming('/about')->create();

    // Previously publish() had to catch this; the unique index now stops it earlier.
    expect(fn () => Page::factory()->claiming('/about')->create(['draft_body' => 'Mine']))
        ->toThrow(UniqueConstraintViolationException::class);
});

// ─── Section rows ─────────────────────────────────────────────────────────────

it('publishes each competing section snapshot as copies and keeps both revisions recoverable', function (): void {
    $authorA = User::factory()->create();
    $authorB = User::factory()->create();

    $page = Page::factory()->create(['draft_body' => null]);

    createPageSectionRows($page, [
        ['type' => 'core.news', 'options' => ['count' => 2]],
    ]);

    $this->pages->publish($page, $authorA);

    // The second editor replaces the draft rows and publishes their own document.
    $page->refresh()->draftSections()->delete();
    createPageSectionRows($page, [
        ['type' => 'core.rich-text', 'options' => ['html' => '<p>B</p>']],
        ['type' => 'core.news', 'options' => ['count' => 5]],
    ]);

    $this->pages->publish($page->refresh(), $authorB);
    $page->refresh();

    $oldest = $page->revisions()->reorder('id')->firstOrFail();
    $newest = $page->revisions()->firstOrFail();

    expect($page->publishedSections()->pluck('type')->all())->toBe(['core.rich-text', 'core.news'])
        ->and($page->publishedSections()->pluck('options')->all())->toEqual([
            ['html' => '<p>B</p>'],
            ['count' => 5],
        ])
        ->and($page->revisions()->count())->toBe(2)
        ->and($oldest->sections()->pluck('options')->all())->toEqual([['count' => 2]])
        ->and($oldest->published_by)->toBe($authorA->id)
        ->and($newest->sections()->pluck('options')->all())->toEqual([
            ['html' => '<p>B</p>'],
            ['count' => 5],
        ])
        ->and($newest->published_by)->toBe($authorB->id);
});

it('publishes an empty draft list as no published rows and keeps the outgoing rows recoverable', function (): void {
    $outgoing = [['type' => 'core.news', 'options' => ['heading' => 'Old', 'count' => 1]]];

    $page = Page::factory()->published()->create([
        'body'       => 'Legacy live copy',
        'draft_body' => null,
    ]);

    createPageSectionRows($page, $outgoing, PageSection::STAGE_PUBLISHED);

    $this->pages->publish($page->refresh());

    $page->refresh();
    $retained = $page->revisions()->where('body', 'Legacy live copy')->firstOrFail();

    expect($page->publishedSections()->count())->toBe(0)
        ->and($page->body)->toBeNull()
        ->and($retained->sections()->pluck('options')->all())->toEqual([$outgoing[0]['options']])
        ->and($page->revisions()->latest('id')->firstOrFail()->sections()->count())->toBe(0);
});

it('retains an unrecorded outgoing section document before the first publish', function (): void {
    $page = Page::factory()->published()->create([
        'body'       => null,
        'draft_body' => null,
    ]);

    createPageSectionRows($page, [
        ['type' => 'core.news', 'options' => ['heading' => 'Old', 'count' => 1]],
    ], PageSection::STAGE_PUBLISHED);

    createPageSectionRows($page, [
        ['type' => 'core.rich-text', 'options' => ['html' => '<p>New</p>']],
    ]);

    expect($page->revisions()->count())->toBe(0);

    $this->pages->publish($page->refresh());

    $page->refresh();
    $retained = $page->revisions()->reorder('id')->firstOrFail();

    expect($page->publishedSections()->pluck('options')->all())->toEqual([['html' => '<p>New</p>']])
        ->and($page->revisions()->count())->toBe(2)
        ->and($retained->sections()->pluck('options')->all())->toEqual([['heading' => 'Old', 'count' => 1]])
        ->and($retained->published_by)->toBeNull();
});

it('writes no section rows when the publish is rolled back', function (): void {
    $page = Page::factory()->claiming('/livemap')->create([
        'body'       => null,
        'draft_body' => null,
    ]);

    createPageSectionRows($page, [
        ['type' => 'core.news', 'options' => ['count' => 2]],
    ]);

    expect(fn () => $this->pages->publish($page))->toThrow(ValidationException::class);

    $page->refresh();

    expect($page->publishedSections()->count())->toBe(0)
        ->and($page->status)->toBe(PageStatus::DRAFT)
        ->and($page->revisions()->count())->toBe(0)
        ->and($page->draftSections()->count())->toBe(1);
});

it('restores a section revision into the draft without changing the publication', function (): void {
    $page = Page::factory()->create(['draft_body' => null]);

    createPageSectionRows($page, [
        ['type' => 'core.news', 'options' => ['count' => 2]],
    ]);
    $this->pages->publish($page);

    $page->refresh()->draftSections()->delete();
    createPageSectionRows($page, [
        ['type' => 'core.rich-text', 'options' => ['html' => '<p>Two</p>']],
    ]);
    $this->pages->publish($page->refresh());

    $oldest = $page->refresh()->revisions()->reorder('id')->firstOrFail();
    $liveBefore = $page->publishedSections()->pluck('options')->all();

    $this->pages->restoreRevision($page->refresh(), $oldest);
    $page->refresh();

    expect($page->draftSections()->pluck('options')->all())->toEqual([['count' => 2]])
        ->and($page->publishedSections()->pluck('options')->all())->toBe($liveBefore)
        ->and($liveBefore)->toEqual([['html' => '<p>Two</p>']]);
});

it('restores an older legacy revision over a section publication', function (): void {
    // A migrated body-only page that has never had a revision.
    $page = Page::factory()->published()->create([
        'body'       => 'Original body',
        'draft_body' => null,
    ]);

    createPageSectionRows($page, [
        ['type' => 'core.news', 'options' => ['count' => 3]],
    ]);

    $this->pages->publish($page->refresh());

    $legacy = $page->revisions()->where('body', 'Original body')->firstOrFail();
    $liveOptions = $page->refresh()->publishedSections()->pluck('options')->all();

    $this->pages->restoreRevision($page->refresh(), $legacy);
    $page->refresh();

    expect($page->draft_body)->toBe('Original body')
        ->and($page->draftSections()->count())->toBe(0)
        // Restoring stages the old content; the publication is untouched.
        ->and($page->body)->toBeNull()
        ->and($page->publishedSections()->pluck('options')->all())->toBe($liveOptions);
});

it('publishes a sections-only draft with an empty body', function (): void {
    $page = Page::factory()->create(['draft_body' => null]);

    createPageSectionRows($page, [
        ['type' => 'core.news', 'options' => ['heading' => 'Dispatches', 'count' => 2]],
    ]);

    $this->pages->publish($page);
    $page->refresh();

    expect($page->body)->toBeNull()
        ->and($page->publishedSections()->pluck('options')->all())->toEqual([['heading' => 'Dispatches', 'count' => 2]])
        ->and($page->revisions()->firstOrFail()->body)->toBeNull()
        ->and($page->revisions()->firstOrFail()->sections()->pluck('options')->all())->toEqual([['heading' => 'Dispatches', 'count' => 2]]);
});
