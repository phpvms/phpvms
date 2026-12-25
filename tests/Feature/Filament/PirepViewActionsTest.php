<?php

use App\Enums\PirepState;
use App\Filament\Resources\Pireps\Pages\ViewPirep;
use App\Models\Pirep;
use App\Services\FinanceService;
use App\Services\PirepService;
use App\Support\Money;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Database\Eloquent\Model;
use Livewire\Livewire;

// The service's refresh() drops nested relations, so each re-render has to load them again.
test('admin view-pirep page re-renders after a decision on a PIREP with transactions', function (string $action, PirepState $state): void {
    $this->seed(RolesPermissionsSeeder::class);
    Model::preventLazyLoading();
    $this->actingAs(createAdminUser());

    $pirep = Pirep::factory()->create(['state' => PirepState::PENDING]);
    // Two or more: Eloquent only blocks lazy loading on models fetched together.
    foreach ([100, 200] as $amount) {
        app(FinanceService::class)->creditToJournal($pirep->user->journal, Money::createFromAmount($amount), $pirep, 'Pay', 'Pay', 'pay');
    }

    $page = Livewire::test(ViewPirep::class, ['record' => $pirep->id])
        ->callAction($action)
        ->assertOk();

    expect($pirep->refresh()->state)->toBe($state);

    if ($state === PirepState::REJECTED) {
        app(PirepService::class)->changeState($pirep, PirepState::ACCEPTED);
        $page->call('toggleLogSort')->assertOk();
    }
})->with([
    'accept' => ['accept', PirepState::ACCEPTED],
    'reject' => ['reject', PirepState::REJECTED],
]);
