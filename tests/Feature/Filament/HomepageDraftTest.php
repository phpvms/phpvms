<?php

declare(strict_types=1);

use App\Enums\PageStatus;
use App\Enums\PageType;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\NavigationItem;
use App\Models\Page;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('creates one public enabled homepage draft at the root and opens its editor', function (): void {
    $component = Livewire::test(ListPages::class)
        ->assertActionVisible('createHomepage');

    $component->callAction('createHomepage')->assertHasNoActionErrors();

    $page = Page::where('path', '/')->sole();

    $component->assertRedirect(PageResource::getUrl('edit', ['record' => $page]));

    expect($page->type)->toBe(PageType::PAGE)
        ->and($page->public)->toBeTrue()
        ->and($page->enabled)->toBeTrue()
        ->and($page->status)->toBe(PageStatus::DRAFT)
        ->and($page->name)->not->toBe('')
        ->and($page->slug)->not->toBe('')
        ->and($page->body)->toBeNull()
        ->and($page->publishedSections()->count())->toBe(0)
        ->and($page->draftSections()->count())->toBe(2)
        ->and($page->draftSections()->pluck('type')->all())->toBe(['core.rich-text', 'core.news'])
        ->and($page->draftSections()->firstOrFail()->options['html'])->not->toBe('')
        // The stock Home and the menu are untouched: the shortcut adds no item.
        ->and(NavigationItem::count())->toBe(0);
});

it('offers the shortcut only while the root is free', function (Page $existing): void {
    $existing->forceFill(['path' => '/'])->save();

    Livewire::test(ListPages::class)->assertActionHidden('createHomepage');
})->with([
    'draft claim'     => fn (): Page => Page::factory()->create(),
    'published claim' => fn (): Page => Page::factory()->published()->create(),
]);

it('reports a stale shortcut without creating a second root', function (): void {
    $component = Livewire::test(ListPages::class)
        ->assertActionVisible('createHomepage');

    $winner = Page::factory()->published()->claiming('/')->create(['name' => 'The Winner']);

    // What a click on the now-stale button runs. Filament refuses to dispatch
    // an action that has since become hidden, so the execution path is called
    // directly; its own checks are what protect the winner.
    $component->call('createHomepageDraft')->assertNotified();

    expect(Page::where('path', '/')->count())->toBe(1)
        ->and(Page::where('path', '/')->sole()->is($winner))->toBeTrue()
        ->and($winner->refresh()->name)->toBe('The Winner')
        // The shortcut did not try to take the root by force.
        ->and(Page::where('name', 'Home')->exists())->toBeFalse();
});

it('creates the draft even when another page is already named Home', function (): void {
    $unrelated = Page::factory()->create(['name' => 'Home', 'slug' => 'home']);

    Livewire::test(ListPages::class)->callAction('createHomepage')->assertHasNoActionErrors();

    $home = Page::where('path', '/')->sole();

    expect($home->is($unrelated))->toBeFalse()
        ->and($home->name)->not->toBe('Home')
        ->and($home->slug)->not->toBe('home')
        ->and($unrelated->refresh()->path)->toBeNull();
});

it('does not offer the shortcut to a user without page creation permission', function (): void {
    $viewer = User::factory()->create();
    $viewer->givePermissionTo(['view:dashboard', 'view:page']);
    $this->actingAs($viewer->fresh());

    Livewire::test(ListPages::class)
        ->assertActionHidden('createHomepage');
});
