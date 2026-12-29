<?php

declare(strict_types=1);

require_once __DIR__.'/Support.php';

use App\Models\Page;
use App\Models\PageSection;
use App\Services\PageService;
use App\Services\SettingService;

beforeEach(function (): void {
    useAirside();
    $this->withoutVite();
    app(SettingService::class)->save('general.site_name', 'Acme <Virtual>');
});

function termsMigration(): object
{
    return require database_path('migrations_data/2026_12_29_000000_create_terms_page.php');
}

it('shows the edited terms page at registration with the airline name escaped', function (): void {
    termsMigration()->up();
    $page = Page::query()->byPath('/terms')->sole();

    app(PageService::class)->syncDraftSections($page, [[
        'type'    => 'core.rich-text',
        'options' => ['html' => '<p>House rules of {{airline_name}}.</p>'],
    ]]);
    app(PageService::class)->publish($page);

    $this->get('/register')->assertOk()
        ->assertSee('House rules of Acme &lt;Virtual&gt;.', false)
        ->assertDontSee('offers this Web site');

    expect(PageSection::query()->where('page_id', $page->id)->first()->options['html'])
        ->toContain('{{airline_name}}');
});

it('shows the built-in terms when the page is not published', function (): void {
    termsMigration()->up();
    app(PageService::class)->unpublish(Page::query()->byPath('/terms')->sole());

    $this->get('/register')->assertOk()
        ->assertSee('Acme &lt;Virtual&gt; offers this Web site', false);
});

it('leaves an existing page at /terms alone', function (): void {
    $own = Page::factory()->create(['name' => 'Rules', 'path' => '/terms']);

    termsMigration()->up();

    expect(Page::query()->count())->toBe(1)
        ->and($own->fresh()->name)->toBe('Rules')
        ->and(PageSection::query()->count())->toBe(0);
});
