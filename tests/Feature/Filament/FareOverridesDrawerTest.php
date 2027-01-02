<?php

declare(strict_types=1);

use App\Enums\FareOverrideType;
use App\Filament\RelationManagers\FaresRelationManager;
use App\Filament\Resources\FlightBundles\Resources\Flight\Pages\EditFlight;
use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Models\Fare;
use App\Models\Flight;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\FareService;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    updateSetting('fares.auto_price', false);
    updateSetting('units.currency', 'USD');
    createAdminUser();

    $this->fares = app(FareService::class);
    $this->fare = Fare::factory()->create(['price' => 200, 'cost' => 40, 'capacity' => 180]);
});

function faresOf(Flight|Subfleet $owner): Testable
{
    return Livewire::test(FaresRelationManager::class, [
        'ownerRecord' => $owner,
        'pageClass'   => $owner instanceof Flight ? EditFlight::class : EditSubfleet::class,
    ]);
}

function flightWithSubfleets(Fare $fare, string ...$prices): Flight
{
    $flight = Flight::factory()->create();
    foreach ($prices as $i => $price) {
        $subfleet = Subfleet::factory()->create(['name' => 'Fleet '.$i, 'type' => 'F'.$i]);
        app(FareService::class)->setForSubfleet($subfleet, $fare, ['price' => $price]);
        $flight->subfleets()->attach($subfleet);
    }

    app(FareService::class)->setForFlight($flight, $fare);

    return $flight;
}

it('saves numbers with their type and shows the result in the table', function (): void {
    $subfleet = Subfleet::factory()->create();
    $this->fares->setForSubfleet($subfleet, $this->fare);

    faresOf($subfleet)
        ->assertTableColumnStateSet('pivot.price', '$200.00', $this->fare)
        ->callTableAction('edit', $this->fare, [
            'price'    => '75', 'price_type' => 'percent',
            'cost'     => '0', 'cost_type' => 'amount',
            'capacity' => '', 'capacity_type' => 'amount',
        ])
        ->assertHasNoTableActionErrors()
        ->assertTableColumnStateSet('pivot.price', '$200.00 → $150.00', $this->fare)
        ->assertTableColumnStateSet('pivot.cost', '$40.00 → $0.00', $this->fare)
        ->assertTableColumnStateSet('pivot.capacity', '180', $this->fare);

    $pivot = $subfleet->fares()->first()->pivot;
    expect($pivot->price)->toBe(75.0)
        ->and($pivot->price_type)->toBe(FareOverrideType::Percent)
        ->and($pivot->cost)->toBe(0.0)
        ->and($pivot->capacity)->toBeNull();
});

it('goes back to inherited when a field is emptied', function (): void {
    $subfleet = Subfleet::factory()->create();
    $this->fares->setForSubfleet($subfleet, $this->fare, ['price' => '50%']);

    faresOf($subfleet)
        ->mountTableAction('edit', $this->fare)
        ->assertTableActionDataSet(['price' => 50, 'price_type' => 'percent'])
        ->setTableActionData(['price' => ''])
        ->callMountedTableAction()
        ->assertHasNoTableActionErrors();

    expect($subfleet->fares()->first()->pivot->price)->toBeNull();
});

it('updates the result while typing', function (): void {
    $subfleet = Subfleet::factory()->create();
    $this->fares->setForSubfleet($subfleet, $this->fare);

    faresOf($subfleet)
        ->mountTableAction('edit', $this->fare)
        ->assertMountedActionModalSee('Inherited: $200.00')
        ->setTableActionData(['price' => '50'])
        ->assertMountedActionModalSee('$200.00 → $50.00')
        ->setTableActionData(['price_type' => 'percent'])
        ->assertMountedActionModalSee('50% of the inherited value: $200.00 → $100.00')
        ->setTableActionData(['capacity' => '105', 'capacity_type' => 'percent'])
        ->assertMountedActionModalSee('180 → 189');
});

it('starts a flight override from each subfleet value', function (): void {
    $flight = flightWithSubfleets($this->fare, '100', '150%');

    faresOf($flight)
        ->assertTableColumnStateSet('pivot.price', '$100.00 – $300.00', $this->fare)
        ->mountTableAction('edit', $this->fare)
        ->setTableActionData(['price' => '50', 'price_type' => 'percent'])
        ->assertMountedActionModalSee('Fleet 0 (F0): $100.00 → $50.00')
        ->assertMountedActionModalSee('Fleet 1 (F1): $300.00 → $150.00')
        ->callMountedTableAction()
        ->assertTableColumnStateSet('pivot.price', '$100.00 – $300.00 → $50.00 – $150.00', $this->fare);
});

it('keeps subfleets with the same name and type apart', function (): void {
    $flight = flightWithSubfleets($this->fare, '100', '300');
    Subfleet::query()->update(['name' => 'A320', 'type' => 'A320']);

    faresOf($flight->fresh())->assertTableColumnStateSet('pivot.price', '$100.00 – $300.00', $this->fare);
});

it('shows what the flight charges for a subfleet without fares', function (): void {
    $flight = flightWithSubfleets($this->fare, '100');
    $flight->subfleets()->attach($empty = Subfleet::factory()->create());
    $this->fares->setForFlight($flight, $this->fare, ['price' => '50%']);

    faresOf($flight->fresh())->assertTableColumnStateSet('pivot.price', '$100.00 – $200.00 → $50.00 – $100.00', $this->fare);
    expect($this->fares->getAllFares($flight->fresh(), $empty)[0]->price)->toBe(100.0);
});

it('starts from the subfleets a flight inherits from its bundle', function (): void {
    $subfleet = Subfleet::factory()->create();
    $this->fares->setForSubfleet($subfleet, $this->fare, ['price' => '100']);
    $flight = Flight::factory()->create();
    $flight->bundle->subfleets()->attach($subfleet);
    $this->fares->setForFlight($flight, $this->fare, ['price' => '50%']);

    faresOf($flight->fresh())->assertTableColumnStateSet('pivot.price', '$100.00 → $50.00', $this->fare);
});

it('starts from the fare itself when its only subfleet has no fares', function (): void {
    $flight = Flight::factory()->create();
    $flight->subfleets()->attach(Subfleet::factory()->create());
    $this->fares->setForFlight($flight, $this->fare, ['price' => '+10%']);

    faresOf($flight)->assertTableColumnStateSet('pivot.price', '$200.00 → $220.00', $this->fare);
});

it('follows the permission on the subfleet, not on fares', function (string $permission, bool $mayEdit): void {
    // Admin policies only apply while the panel is serving.
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setServingStatus();

    $subfleet = Subfleet::factory()->create();
    $this->fares->setForSubfleet($subfleet, $this->fare);

    $user = User::factory()->create();
    $user->givePermissionTo('view:subfleet', 'view:fare', $permission);
    $this->actingAs($user->fresh());

    $page = faresOf($subfleet);
    $mayEdit ? $page->assertTableActionVisible('edit', $this->fare) : $page->assertTableActionHidden('edit', $this->fare);
})->with([
    'subfleet editor' => ['edit:subfleet', true],
    'fare editor'     => ['edit:fare', false],
]);
