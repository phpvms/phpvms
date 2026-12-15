<?php

declare(strict_types=1);

use App\Enums\PageType;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Schemas\SectionFormState;
use App\Models\Page;
use App\Models\PageSection;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Str;
use Livewire\Livewire;

require_once __DIR__.'/../Pages/PageSectionTestSupport.php';

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

/**
 * One Builder row for an available type.
 *
 * @param  array<string, mixed>                            $data
 * @return array{type: string, data: array<string, mixed>}
 */
function editorRow(string $typeId, array $data): array
{
    return ['type' => SectionFormState::blockName($typeId), 'data' => $data];
}

/**
 * @param  array<string, mixed>                                                          $options
 * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}
 */
function editorInstance(string $typeId, array $options, bool $enabled = true, ?string $id = null): array
{
    return [
        'id'      => $id ?? (string) Str::uuid(),
        'type'    => $typeId,
        'enabled' => $enabled,
        'options' => $options,
    ];
}

/**
 * The Builder state an open edit form is holding.
 *
 * @return array<int, array{type: string, data: array<string, mixed>}>
 */
function editorState(Page $page): array
{
    /** @var array<int, array{type: string, data: array<string, mixed>}> $state */
    $state = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->get('data')['draft_sections'];

    return array_values($state);
}

it('creates a page with sections through the builder', function (): void {
    Livewire::test(CreatePage::class)
        ->fillForm([
            'name'           => 'Rules',
            'type'           => PageType::PAGE->value,
            'public'         => false,
            'enabled'        => true,
            'draft_sections' => [
                editorRow('core.rich-text', [
                    SectionFormState::INSTANCE_KEY => (string) Str::uuid(),
                    SectionFormState::ENABLED_KEY  => true,
                    'html'                         => '<p>Be nice</p>',
                ]),
                editorRow('core.news', [
                    SectionFormState::INSTANCE_KEY => (string) Str::uuid(),
                    SectionFormState::ENABLED_KEY  => true,
                    'heading'                      => 'Dispatches',
                    'count'                        => 4,
                ]),
            ],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $page = Page::where('name', 'Rules')->firstOrFail();
    $draft = pageSectionDocument($page);

    expect($draft)->toHaveCount(2)
        ->and($draft[0]['type'])->toBe('core.rich-text')
        ->and($draft[0]['options']['html'])->toBe('<p>Be nice</p>')
        ->and($draft[1]['type'])->toBe('core.news')
        ->and($draft[1]['options'])->toEqual(['heading' => 'Dispatches', 'count' => 4])
        // Nothing has been published, so nothing is live.
        ->and($page->body)->toBeNull()
        ->and($page->publishedSections()->count())->toBe(0);
});

it('saves reordered, hidden, edited and removed rows without changing live output', function (): void {
    $page = Page::factory()->published()->create([
        'body'       => 'LIVE-BODY',
        'draft_body' => null,
    ]);

    createPageSectionRows($page, [
        editorInstance('core.rich-text', ['html' => '<p>LIVE-SECTION</p>']),
    ], PageSection::STAGE_PUBLISHED);

    createPageSectionRows($page, [
        editorInstance('core.news', ['heading' => 'FIRST', 'count' => 2]),
        editorInstance('core.news', ['heading' => 'SECOND', 'count' => 5]),
        editorInstance('core.rich-text', ['html' => '<p>THIRD</p>']),
    ], PageSection::STAGE_DRAFT);

    $state = editorState($page);

    expect($state)->toHaveCount(3);

    // Hide the second row, edit it, remove the third and move it to the front.
    $state[1]['data'][SectionFormState::ENABLED_KEY] = false;
    $state[1]['data']['heading'] = 'SECOND EDITED';
    $state[1]['data']['count'] = 7;

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['draft_sections' => [$state[1], $state[0]]])
        ->call('save')
        ->assertHasNoFormErrors();

    $page->refresh();
    $saved = $page->draftSections()->get();

    expect($saved)->toHaveCount(2)
        ->and($saved[0]->options)->toEqual(['heading' => 'SECOND EDITED', 'count' => 7])
        ->and($saved[0]->enabled)->toBeFalse()
        ->and($saved[1]->options)->toEqual(['heading' => 'FIRST', 'count' => 2])
        ->and($saved[1]->enabled)->toBeTrue()
        // The live page is untouched by a draft save.
        ->and($page->body)->toBe('LIVE-BODY')
        ->and($page->publishedSections()->pluck('options')->all())->toEqual([['html' => '<p>LIVE-SECTION</p>']]);
});

it('rejects a fabricated block type on save', function (): void {
    $page = Page::factory()->create(['draft_body' => null]);

    Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->fillForm(['draft_sections' => [
            ['type' => 'type__core__invented', 'data' => [SectionFormState::INSTANCE_KEY => (string) Str::uuid()]],
        ]])
        ->call('save')
        ->assertHasFormErrors(['draft_sections']);

    expect($page->refresh()->draftSections()->count())->toBe(0);
});
