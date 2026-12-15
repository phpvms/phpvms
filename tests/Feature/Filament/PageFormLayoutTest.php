<?php

declare(strict_types=1);

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Models\Page;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Schemas\Components\Section;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('shows the visibility section after the content section', function (): void {
    $page = Page::factory()->create();

    $schema = Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
        ->instance()
        ->getSchema('form');

    $headings = collect($schema->getComponents())
        ->filter(fn ($component): bool => $component instanceof Section)
        ->map(fn (Section $section): string => (string) $section->getHeading())
        ->values()
        ->all();

    expect($headings)->toBe([
        __('filament.page_information'),
        __('common.content'),
        __('filament.page_visibility'),
    ]);
});
