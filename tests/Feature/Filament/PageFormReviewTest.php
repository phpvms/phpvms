<?php

declare(strict_types=1);

use App\Enums\PageStatus;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Str;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

/**
 * @param  array<string, mixed>                                                          $options
 * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}
 */
function reviewSection(string $typeId, array $options): array
{
    return [
        'id'      => (string) Str::uuid(),
        'type'    => $typeId,
        'enabled' => true,
        'options' => $options,
    ];
}

it('renders the preview action so it saves the draft before opening the preview', function (): void {
    $page = Page::factory()->create(['draft_body' => null, 'draft_sections' => []]);

    $html = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])->html();

    expect($html)->toContain('$wire.save(false, false)')
        ->and($html)->toContain(route('frontend.pages.preview', ['page' => $page->getKey()]));
});

it('saves the draft for the preview without publishing it', function (): void {
    $this->withoutVite();

    $live = [reviewSection('core.html', ['html' => '<p>LIVE-SECTION</p>'])];

    $page = Page::factory()->published()->create([
        'body'           => 'LIVE-BODY',
        'sections'       => $live,
        'draft_body'     => null,
        'draft_sections' => [reviewSection('core.html', ['html' => '<p>DRAFT-BEFORE</p>'])],
    ]);

    $component = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()]);

    $state = $component->get('data')['draft_sections'];
    $state[0]['data']['html'] = '<p>DRAFT-AFTER</p>';

    $component->fillForm(['draft_sections' => $state])
        ->call('save', false)
        ->assertHasNoFormErrors();

    $page->refresh();

    expect($page->draft_sections[0]['options']['html'])->toContain('DRAFT-AFTER')
        ->and($page->sections)->toBe($live)
        ->and($page->body)->toBe('LIVE-BODY')
        ->and($page->status)->toBe(PageStatus::PUBLISHED)
        ->and($page->published_at)->not->toBeNull();

    $this->get(route('frontend.pages.preview', ['page' => $page->getKey()]))
        ->assertOk()
        ->assertSee('DRAFT-AFTER')
        ->assertDontSee('LIVE-SECTION');
});
