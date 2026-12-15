<?php

declare(strict_types=1);

use App\Models\Page;
use App\Models\PageSection;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;

require_once __DIR__.'/PageSectionTestSupport.php';

// The preview route is under admin/, which the theme middleware renders on
// the default theme (airside), whose layout needs built Vite assets.
beforeEach(fn () => $this->withoutVite());

it('shows the draft on the preview and the published body on the live url', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $page = Page::factory()->published()->claiming('/about')->create([
        'body'       => 'Published copy',
        'draft_body' => 'Draft copy',
    ]);

    $this->actingAs(createAdminUser())
        ->get(route('frontend.pages.preview', ['page' => $page->id]))
        ->assertOk()
        ->assertSee('Draft copy')
        ->assertDontSee('Published copy');

    auth()->logout();

    $this->get('/about')->assertOk()->assertSee('Published copy')->assertDontSee('Draft copy');

    expect($page->refresh()->body)->toBe('Published copy');
});

it('previews a page that was never published', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $page = Page::factory()->create(['draft_body' => 'Unreleased']);

    $this->actingAs(createAdminUser())
        ->get(route('frontend.pages.preview', ['page' => $page->id]))
        ->assertOk()
        ->assertSee('Unreleased');
});

it('forbids a user without the edit page permission', function (): void {
    $page = Page::factory()->create(['draft_body' => 'Unreleased']);

    $this->actingAs(User::factory()->create())
        ->get(route('frontend.pages.preview', ['page' => $page->id]))
        ->assertForbidden();
});

it('lets a user holding edit:page preview', function (): void {
    $page = Page::factory()->create(['draft_body' => 'Unreleased']);
    Permission::firstOrCreate(['name' => 'edit:page', 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo('edit:page');

    $this->actingAs($user->fresh())
        ->get(route('frontend.pages.preview', ['page' => $page->id]))
        ->assertOk();
});

it('redirects a guest to login', function (): void {
    $page = Page::factory()->create();

    $this->get(route('frontend.pages.preview', ['page' => $page->id]))
        ->assertRedirect();
});

// ─── Section rows ─────────────────────────────────────────────────────────────

it('previews the draft section rows while the published ones stay live', function (): void {
    $this->seed(RolesPermissionsSeeder::class);

    $page = Page::factory()->published()->claiming('/about')->create([
        'body'       => null,
        'draft_body' => null,
    ]);

    createPageSectionRows($page, [
        ['type' => 'core.rich-text', 'options' => ['html' => '<p>LIVE-SECTION-TEXT</p>']],
    ], PageSection::STAGE_PUBLISHED);

    createPageSectionRows($page, [
        ['type' => 'core.rich-text', 'options' => ['html' => '<p>DRAFT-SECTION-TEXT</p>']],
        ['type' => 'core.news', 'options' => ['heading' => 'DRAFT-NEWS', 'count' => 2]],
    ], PageSection::STAGE_DRAFT);

    $this->actingAs(createAdminUser())
        ->get(route('frontend.pages.preview', ['page' => $page->id]))
        ->assertOk()
        ->assertSee('DRAFT-SECTION-TEXT')
        ->assertSee(__('filament.page_section_editor.news_empty_preview'))
        ->assertDontSee('LIVE-SECTION-TEXT');

    auth()->logout();

    $this->get('/about')
        ->assertOk()
        ->assertSee('LIVE-SECTION-TEXT')
        ->assertDontSee('DRAFT-SECTION-TEXT')
        ->assertDontSee(__('filament.page_section_editor.news_empty_preview'));

    $published = $page->refresh()->publishedSections()->get();

    expect($published)->toHaveCount(1)
        ->and($published->first()->options)->toBe(['html' => '<p>LIVE-SECTION-TEXT</p>']);
});

it('previews a legacy draft body when there are no draft rows', function (): void {
    $this->seed(RolesPermissionsSeeder::class);

    $page = Page::factory()->published()->claiming('/about')->create([
        'body'       => null,
        'draft_body' => 'LEGACY-DRAFT-BODY',
    ]);

    createPageSectionRows($page, [
        ['type' => 'core.rich-text', 'options' => ['html' => '<p>LIVE-SECTION-TEXT</p>']],
    ], PageSection::STAGE_PUBLISHED);

    $this->actingAs(createAdminUser())
        ->get(route('frontend.pages.preview', ['page' => $page->id]))
        ->assertOk()
        ->assertSee('LEGACY-DRAFT-BODY')
        ->assertDontSee('LIVE-SECTION-TEXT');
});

it('never shows a draft document to a visitor without the preview permission', function (): void {
    $this->seed(RolesPermissionsSeeder::class);

    $page = Page::factory()->published()->claiming('/about')->create([
        'body'       => null,
        'draft_body' => null,
    ]);

    createPageSectionRows($page, [
        ['type' => 'core.rich-text', 'options' => ['html' => '<p>LIVE-SECTION-TEXT</p>']],
    ], PageSection::STAGE_PUBLISHED);

    createPageSectionRows($page, [
        ['type' => 'core.rich-text', 'options' => ['html' => '<p>DRAFT-SECTION-TEXT</p>']],
    ], PageSection::STAGE_DRAFT);

    $this->actingAs(User::factory()->create())
        ->get(route('frontend.pages.preview', ['page' => $page->id]))
        ->assertForbidden();

    auth()->logout();

    $this->get('/about')
        ->assertOk()
        ->assertSee('LIVE-SECTION-TEXT')
        ->assertDontSee('DRAFT-SECTION-TEXT');
});
