<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use Database\Seeders\RolesPermissionsSeeder;

/**
 * The collapsed rail's module flyouts are float-positioned against a nav that
 * scrolls, so the float plugin clips them to that 76px column. With flip on,
 * the flyout overflows it on both sides and best-fit could pick the side past
 * the viewport edge, which hid it entirely at some root font sizes.
 */
beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

/**
 * @return list<string>
 */
function railFlyoutFloatDirectives(string $html): array
{
    preg_match_all('/<li[^>]*class="[^"]*fi-sidebar-group\b.*?(x-float[.\w-]*)=/s', $html, $matches);

    return $matches[1];
}

test('rail flyouts never flip to the far side of the rail', function (): void {
    $directives = railFlyoutFloatDirectives(
        $this->get(Dashboard::getUrl())->assertSuccessful()->getContent(),
    );

    expect($directives)->not->toBeEmpty();

    foreach ($directives as $directive) {
        expect($directive)
            ->toStartWith('x-float.placement.right-start')
            ->not->toContain('.flip');
    }
});

test('rail flyouts shift vertically to stay inside the viewport', function (): void {
    $directives = railFlyoutFloatDirectives(
        $this->get(Dashboard::getUrl())->assertSuccessful()->getContent(),
    );

    expect($directives)->not->toBeEmpty();

    foreach ($directives as $directive) {
        expect($directive)->toContain('.shift');
    }
});
