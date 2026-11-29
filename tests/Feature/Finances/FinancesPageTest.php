<?php

declare(strict_types=1);

use App\Filament\Pages\Finances;
use App\Filament\Widgets\Finances\BalanceStatWidget;
use App\Filament\Widgets\Finances\CostsStatWidget;
use App\Filament\Widgets\Finances\MarginStatWidget;
use App\Filament\Widgets\Finances\NetStatWidget;
use App\Filament\Widgets\Finances\RevenueStatWidget;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Testing\TestResponse;

use function Pest\Livewire\livewire;

/**
 * Whether the response renders the given Livewire component. Mirrors Livewire's
 * own assertSeeLivewire() macro, which PHPStan cannot see.
 *
 * @param class-string $component
 */
function financePageRenders(TestResponse $response, string $component): bool
{
    $name = app('livewire.factory')->resolveComponentName($component);

    return str_contains((string) $response->getContent(), trim(htmlspecialchars(json_encode(['name' => $name], JSON_THROW_ON_ERROR)), '{}'));
}

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

it('renders for an admin and forbids users without the permission', function (): void {
    $this->get(Finances::getUrl())->assertOk();

    $this->actingAs(User::factory()->create());

    $this->get(Finances::getUrl())->assertForbidden();
});

it('defaults to year to date', function (): void {
    livewire(Finances::class)
        ->assertSet('period', 'ytd')
        ->assertSet('book', 'airline');
});

it('switches books and keeps the choice in the URL', function (): void {
    livewire(Finances::class)
        ->call('setBook', 'pilots')
        ->assertSet('book', 'pilots');

    $this->get(Finances::getUrl().'?book=pilots')->assertOk();
});

it('switches books with the admin banner tabs', function (): void {
    $this->get(Finances::getUrl(['book' => Finances::BOOK_PILOTS]))
        ->assertOk()
        ->assertSee('class="banner-tabs"', escape: false)
        ->assertSee('href="'.e(Finances::getUrl(['book' => Finances::BOOK_AIRLINE])).'"', escape: false)
        ->assertSee('id="t-'.Finances::BOOK_PILOTS.'"', escape: false)
        ->assertSeeInOrder(['id="t-'.Finances::BOOK_PILOTS.'"', 'aria-selected="true"'], escape: false)
        ->assertSee(['Airline books', 'Pilot books'])
        ->assertDontSee("Pilots' books");
});

it('reserves the banner tab strip under the page header', function (): void {
    $this->get(Finances::getUrl())
        ->assertOk()
        ->assertSee('fi-finances-page', escape: false);
});

it('falls back to the airline book for an unknown book value', function (): void {
    livewire(Finances::class)
        ->call('setBook', 'nonsense')
        ->assertSet('book', 'airline');

    livewire(Finances::class, ['book' => 'nonsense'])
        ->assertSet('book', 'airline');
});

it('restores the last selection from its own session key, not the reports one', function (): void {
    session()->put('reports_filters', ['period' => '7d', 'start' => null, 'end' => null, 'airlines' => []]);

    livewire(Finances::class)->assertSet('period', 'ytd');

    livewire(Finances::class)->call('setPeriod', '14d');

    expect(session('finances_filters.period'))->toBe('14d')
        ->and(session('reports_filters.period'))->toBe('7d');

    livewire(Finances::class)->assertSet('period', '14d');
});

it('shows the stat strip on the airline book only', function (): void {
    $stats = [
        RevenueStatWidget::class,
        CostsStatWidget::class,
        NetStatWidget::class,
        MarginStatWidget::class,
        BalanceStatWidget::class,
    ];

    $airline = $this->get(Finances::getUrl());
    foreach ($stats as $widget) {
        expect(financePageRenders($airline, $widget))->toBeTrue();
    }

    $pilots = $this->get(Finances::getUrl().'?book=pilots');
    foreach ($stats as $widget) {
        expect(financePageRenders($pilots, $widget))->toBeFalse();
    }
});
