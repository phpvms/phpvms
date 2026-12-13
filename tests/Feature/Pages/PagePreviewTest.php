<?php

declare(strict_types=1);

use App\Models\Page;
use App\Models\Permission;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Str;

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

// ─── Section documents ────────────────────────────────────────────────────────

/**
 * @param  array<string, mixed>                                                          $options
 * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}
 */
function previewSection(string $type, array $options = [], bool $enabled = true): array
{
    return [
        'id'      => (string) Str::uuid(),
        'type'    => $type,
        'enabled' => $enabled,
        'options' => $options,
    ];
}

it('previews the draft section document while the published one stays live', function (): void {
    $this->seed(RolesPermissionsSeeder::class);

    $published = [previewSection('core.rich-text', ['html' => '<p>LIVE-SECTION-TEXT</p>'])];

    $page = Page::factory()->published()->claiming('/about')->create([
        'body'           => null,
        'sections'       => $published,
        'draft_body'     => null,
        'draft_sections' => [
            previewSection('core.rich-text', ['html' => '<p>DRAFT-SECTION-TEXT</p>']),
            previewSection('core.news', ['heading' => 'DRAFT-NEWS', 'count' => 2]),
        ],
    ]);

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

    expect($page->refresh()->sections)->toBe($published);
});

it('previews a null legacy draft body', function (): void {
    $this->seed(RolesPermissionsSeeder::class);

    $page = Page::factory()->published()->claiming('/about')->create([
        'body'           => null,
        'sections'       => [previewSection('core.rich-text', ['html' => '<p>LIVE-SECTION-TEXT</p>'])],
        'draft_body'     => 'LEGACY-DRAFT-BODY',
        'draft_sections' => null,
    ]);

    $this->actingAs(createAdminUser())
        ->get(route('frontend.pages.preview', ['page' => $page->id]))
        ->assertOk()
        ->assertSee('LEGACY-DRAFT-BODY')
        ->assertDontSee('LIVE-SECTION-TEXT');
});

it('never shows a draft document to a visitor without the preview permission', function (): void {
    $this->seed(RolesPermissionsSeeder::class);

    $page = Page::factory()->published()->claiming('/about')->create([
        'body'           => null,
        'sections'       => [previewSection('core.rich-text', ['html' => '<p>LIVE-SECTION-TEXT</p>'])],
        'draft_body'     => null,
        'draft_sections' => [previewSection('core.rich-text', ['html' => '<p>DRAFT-SECTION-TEXT</p>'])],
    ]);

    $this->actingAs(User::factory()->create())
        ->get(route('frontend.pages.preview', ['page' => $page->id]))
        ->assertForbidden();

    auth()->logout();

    $this->get('/about')
        ->assertOk()
        ->assertSee('LIVE-SECTION-TEXT')
        ->assertDontSee('DRAFT-SECTION-TEXT');
});
