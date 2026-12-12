<?php

declare(strict_types=1);

use App\Filament\Pages\Finances;
use App\Filament\Widgets\Finances\BalanceStatWidget;
use App\Filament\Widgets\Finances\CostsStatWidget;
use App\Filament\Widgets\Finances\MarginStatWidget;
use App\Filament\Widgets\Finances\NetStatWidget;
use App\Filament\Widgets\Finances\RevenueStatWidget;
use App\Models\Airline;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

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

it('hides the currency picker when the books hold one currency', function (): void {
    financeTx(Airline::factory()->create()->journal, ['credit' => 1000]);

    $this->get(Finances::getUrl())
        ->assertOk()
        ->assertDontSee('setCurrency(', escape: false);
});

it('shows the currency picker when the books hold several currencies', function (): void {
    $journal = Airline::factory()->create()->journal;
    financeTx($journal, ['credit' => 1000]);
    financeTx($journal, ['credit' => 700, 'currency' => 'EUR']);
    financeTx($journal, ['credit' => 300, 'currency' => 'GBP']);

    $response = $this->get(Finances::getUrl())
        ->assertOk()
        ->assertSeeInOrder(["setCurrency('USD')", "setCurrency('EUR')", "setCurrency('GBP')"], escape: false)
        ->assertSee('· USD');

    expect((string) $response->getContent())
        ->toMatch('/aria-pressed="true"\s+wire:click="setCurrency\(\'USD\'\)"/')
        ->toMatch('/aria-pressed="false"\s+wire:click="setCurrency\(\'EUR\'\)"/');
});

it('starts on the VA currency and hands the picked one to the widgets', function (): void {
    $journal = Airline::factory()->create()->journal;
    financeTx($journal, ['credit' => 700, 'currency' => 'EUR']);
    financeTx($journal, ['credit' => 1000]);

    livewire(Finances::class)
        ->assertSet('filters.currency', 'USD')
        ->call('setCurrency', 'EUR')
        ->assertSet('currency', 'EUR')
        ->assertSet('filters.currency', 'EUR');
});

it('falls back to the VA currency for a currency the books do not hold', function (): void {
    $journal = Airline::factory()->create()->journal;
    financeTx($journal, ['credit' => 700, 'currency' => 'EUR']);
    financeTx($journal, ['credit' => 1000]);

    Livewire::withQueryParams(['currency' => 'XYZ'])
        ->test(Finances::class)
        ->assertSet('filters.currency', 'USD');
});

it('falls back to the only currency held when the VA currency has no rows', function (): void {
    financeTx(Airline::factory()->create()->journal, ['credit' => 700, 'currency' => 'EUR']);

    livewire(Finances::class)->assertSet('filters.currency', 'EUR');
});

it('offers the pilot journal currencies on the pilots book', function (): void {
    User::factory()->create();
    User::factory()->create()->journal->update(['currency' => 'EUR']);

    $this->get(Finances::getUrl(['book' => Finances::BOOK_PILOTS]))
        ->assertOk()
        ->assertSee("setCurrency('EUR')", escape: false);
});

it('keeps the picked currency on the book tabs', function (): void {
    $journal = Airline::factory()->create()->journal;
    financeTx($journal, ['credit' => 700, 'currency' => 'EUR']);
    financeTx($journal, ['credit' => 1000]);

    $this->get(Finances::getUrl(['currency' => 'EUR']))
        ->assertOk()
        ->assertSee('href="'.e(Finances::getUrl(['book' => Finances::BOOK_PILOTS, 'currency' => 'EUR'])).'"', escape: false)
        ->assertSee('· EUR');
});
