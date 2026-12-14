<?php

declare(strict_types=1);

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Schemas\SectionFormState;
use App\Models\Page;
use App\Models\PageSection;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Forms\Components\Builder;
use Filament\Forms\Components\Builder\Block;
use Illuminate\Support\Str;
use Livewire\Livewire;

require_once __DIR__.'/../Pages/PageSectionTestSupport.php';

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

/**
 * The page form's section Builder, wherever it sits in the schema.
 */
function pageSectionBuilder(object $component): Builder
{
    $schema = $component->getSchema('form');

    foreach ($schema->getComponents(withHidden: true) as $section) {
        foreach ($section->getChildSchemas(withHidden: true) as $childSchema) {
            foreach ($childSchema->getComponents(withHidden: true) as $field) {
                if ($field instanceof Builder) {
                    return $field;
                }
            }
        }
    }

    throw new RuntimeException('The page form has no section Builder.');
}

it('lists only registered section types in the add menu', function (): void {
    $page = Page::factory()->create(['draft_body' => null]);

    $component = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);
    $builder = pageSectionBuilder($component->instance());

    $pickerNames = array_map(
        static fn (Block $block): string => $block->getName(),
        $builder->getBlockPickerBlocks(),
    );

    expect($pickerNames)->toContain(SectionFormState::blockName('core.rich-text'))
        ->and($pickerNames)->toContain(SectionFormState::blockName('core.news'))
        ->and($pickerNames)->toContain(SectionFormState::blockName('core.html'))
        ->and($pickerNames)->not->toContain(SectionFormState::UNAVAILABLE_BLOCK);

    // The placeholder stays in the schema so a stored instance still renders.
    $allNames = array_map(
        static fn (Block $block): string => $block->getName(),
        $builder->getBlocks(),
    );

    expect($allNames)->toContain(SectionFormState::UNAVAILABLE_BLOCK);

    // And the rendered add menu never offers it.
    $placeholderLabel = __('filament.page_section_editor.unavailable_section', ['type' => '']);

    expect($component->html())->not->toContain($placeholderLabel);
});

it('still loads a stored unknown-type section as the unavailable placeholder', function (): void {
    $opaqueId = (string) Str::uuid();

    $page = Page::factory()->create(['draft_body' => null]);

    createPageSectionRows($page, [[
        'id'      => $opaqueId,
        'type'    => 'acme.vanished',
        'enabled' => true,
        'options' => ['slug' => 'opaque'],
    ]], PageSection::STAGE_DRAFT);

    $component = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);

    $state = array_values($component->get('data')['draft_sections']);

    expect($state)->toHaveCount(1)
        ->and($state[0]['type'])->toBe(SectionFormState::UNAVAILABLE_BLOCK)
        ->and($state[0]['data'][SectionFormState::INSTANCE_KEY])->toBe($opaqueId)
        ->and($state[0]['data'][SectionFormState::TYPE_KEY])->toBe('acme.vanished')
        // The stored instance is shown as a named placeholder, not dropped.
        ->and($component->html())->toContain(__('filament.page_section_editor.unavailable_section', ['type' => 'acme.vanished']));

    // The add menu is still clean while that instance is on the page.
    $builder = pageSectionBuilder($component->instance());
    $pickerNames = array_map(
        static fn (Block $block): string => $block->getName(),
        $builder->getBlockPickerBlocks(),
    );

    expect($pickerNames)->not->toContain(SectionFormState::UNAVAILABLE_BLOCK);
});
