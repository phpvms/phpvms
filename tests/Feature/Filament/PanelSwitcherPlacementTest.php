<?php

declare(strict_types=1);

use Database\Seeders\RolesPermissionsSeeder;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\get;

it('renders the panel switcher in the topbar tools, ahead of search, and a static brand in the sidebar', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    actingAs(createAdminUser());

    $html = get('/admin')->assertOk()->getContent();

    // The switcher hangs off GLOBAL_SEARCH_BEFORE, inside the topbar tools.
    expect($html)->toMatch('/class="fi-topbar-end".*class="fi-panel-select".*class="cmdk-trigger"/s');

    // The sidebar band keeps the logo but no longer opens a dropdown.
    preg_match('/<div class="fi-sidebar-top">(.*?)<\/div>\s*<\/div>/s', $html, $band);

    expect($band[1] ?? null)->not->toBeNull()
        ->and($band[1])->toContain('fi-brandbtn-mark')
        ->and($band[1])->not->toContain('fi-dropdown');
});
