<?php

declare(strict_types=1);

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use App\Models\PageSection;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

require_once __DIR__.'/../Pages/PageSectionTestSupport.php';

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

/**
 * @param  array<string, mixed>                                              $options
 * @return array{type: string, enabled: bool, options: array<string, mixed>}
 */
function reviewSection(string $typeId, array $options): array
{
    return [
        'type'    => $typeId,
        'enabled' => true,
        'options' => $options,
    ];
}

it('renders the preview action so it saves the draft before opening the preview', function (): void {
    $page = Page::factory()->create(['draft_body' => null]);

    $html = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->html();

    expect($html)->toContain('$wire.save(false, false)')
        ->and($html)->toContain(route('frontend.pages.preview', ['page' => $page->getKey()]));
});

it('saves the draft for the preview without publishing it', function (): void {
    $this->withoutVite();

    $page = Page::factory()->published()->create([
        'body'       => 'LIVE-BODY',
        'draft_body' => null,
    ]);

    createPageSectionRows($page, [
        reviewSection('core.html', ['html' => '<p>LIVE-SECTION</p>']),
    ], PageSection::STAGE_PUBLISHED);

    createPageSectionRows($page, [
        reviewSection('core.html', ['html' => '<p>DRAFT-BEFORE</p>']),
    ], PageSection::STAGE_DRAFT);

    $component = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);

    $state = $component->get('data')['draft_sections'];
    $state[0]['data']['html'] = '<p>DRAFT-AFTER</p>';

    $component->fillForm(['draft_sections' => $state])
        ->call('save', false)
        ->assertHasNoFormErrors();

    $page->refresh();

    expect($page->draftSections()->firstOrFail()->options['html'])->toContain('DRAFT-AFTER')
        ->and($page->publishedSections()->pluck('options')->all())->toEqual([['html' => '<p>LIVE-SECTION</p>']])
        ->and($page->body)->toBe('LIVE-BODY')
        ->and($page->status)->toBe(PageStatus::PUBLISHED)
        ->and($page->published_at)->not->toBeNull();

    $this->get(route('frontend.pages.preview', ['page' => $page->getKey()]))
        ->assertOk()
        ->assertSee('DRAFT-AFTER')
        ->assertDontSee('LIVE-SECTION');
});
