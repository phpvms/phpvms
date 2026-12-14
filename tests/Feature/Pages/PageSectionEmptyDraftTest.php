<?php

declare(strict_types=1);

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Schemas\SectionFormState;
use App\Models\Page;
use App\Services\PageService;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Str;
use Livewire\Livewire;

require_once __DIR__.'/PageSectionTestSupport.php';

/**
 * The Builder rows an open edit form is holding.
 *
 * @return array<int, array{type: string, data: array<string, mixed>}>
 */
function emptyDraftEditorState(Page $page): array
{
    /** @var array<int, array{type: string, data: array<string, mixed>}> $state */
    $state = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->get('data')['draft_sections'];

    return array_values($state);
}

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('clears the draft body for an explicit empty document and keeps it for null', function (): void {
    $service = app(PageService::class);
    $legacy = '<p>Keep<br>me</p><marquee behavior="scroll">old</marquee>';

    $untouched = Page::factory()->create(['draft_body' => $legacy]);
    $service->syncDraftSections($untouched, null);

    expect($untouched->refresh()->draft_body)->toBe($legacy);

    $emptied = Page::factory()->create(['draft_body' => $legacy]);
    $service->syncDraftSections($emptied, []);

    expect($emptied->refresh()->draft_body)->toBeNull()
        ->and($emptied->draftSections()->count())->toBe(0);
});

it('clears the legacy draft body when the last legacy rich-text block is deleted', function (): void {
    $this->withoutVite();

    $page = Page::factory()->published()->claiming('/about')->create([
        'body'       => 'LIVE-LEGACY-BODY',
        'draft_body' => '<p>LEGACY-DRAFT-BODY</p>',
    ]);

    $state = emptyDraftEditorState($page);

    expect($state)->toHaveCount(1)
        ->and($state[0]['data'][SectionFormState::LEGACY_KEY] ?? false)->toBeTrue();

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['draft_sections' => []])
        ->call('save')
        ->assertHasNoFormErrors();

    $page->refresh();

    expect($page->draft_body)->toBeNull()
        ->and($page->draftSections()->count())->toBe(0)
        ->and(emptyDraftEditorState($page))->toBe([]);

    $this->get(route('frontend.pages.preview', ['page' => $page->getKey()]))
        ->assertOk()
        ->assertDontSee('LEGACY-DRAFT-BODY')
        ->assertDontSee('LIVE-LEGACY-BODY');

    app(PageService::class)->publish($page->refresh());

    $page->refresh();

    expect($page->body)->toBeNull()
        ->and($page->publishedSections()->count())->toBe(0);

    auth()->logout();

    $this->get('/about')
        ->assertOk()
        ->assertDontSee('LEGACY-DRAFT-BODY')
        ->assertDontSee('LIVE-LEGACY-BODY');
});

it('clears the legacy draft body when every row on a body-only page is deleted', function (): void {
    $this->withoutVite();

    $page = Page::factory()->create(['draft_body' => '<p>BODY-FIRST</p>']);

    // Adding a sibling materialises the legacy text as a row; the old body is
    // still stored on the page.
    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['draft_sections' => [
            ...emptyDraftEditorState($page),
            [
                'type' => SectionFormState::blockName('core.news'),
                'data' => [
                    SectionFormState::INSTANCE_KEY => (string) Str::uuid(),
                    SectionFormState::ENABLED_KEY  => true,
                    'heading'                      => 'HEADING-TO-REMOVE',
                    'count'                        => 2,
                ],
            ],
        ]])
        ->call('save')
        ->assertHasNoFormErrors();

    $page->refresh();

    expect($page->draftSections()->count())->toBe(2)
        ->and($page->draft_body)->toBe('<p>BODY-FIRST</p>');

    // Deleting every row is an intentionally empty draft, not a return to the
    // legacy body.
    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['draft_sections' => []])
        ->call('save')
        ->assertHasNoFormErrors();

    $page->refresh();

    expect($page->draft_body)->toBeNull()
        ->and($page->draftSections()->count())->toBe(0)
        ->and(emptyDraftEditorState($page))->toBe([]);

    $this->get(route('frontend.pages.preview', ['page' => $page->getKey()]))
        ->assertOk()
        ->assertDontSee('BODY-FIRST')
        ->assertDontSee('HEADING-TO-REMOVE');

    app(PageService::class)->publish($page->refresh());
    $page->refresh();

    expect($page->body)->toBeNull()
        ->and($page->publishedSections()->count())->toBe(0);
});

it('keeps the legacy draft body byte for byte on an untouched legacy page save', function (): void {
    $legacy = '<p>Keep<br>me</p><marquee behavior="scroll">old</marquee>';

    $page = Page::factory()->create([
        'draft_body' => $legacy,
        'name'       => 'Original Name',
    ]);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['name' => 'Renamed Page'])
        ->call('save')
        ->assertHasNoFormErrors();

    $page->refresh();

    expect($page->draft_body)->toBe($legacy)
        ->and($page->name)->toBe('Renamed Page');
});
