<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use App\Models\Airline;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    updateSetting('general.setup_completed', false);

    $this->admin = createAdminUser(['airline_id' => null]);

    Filament::setCurrentPanel('admin');
    $this->actingAs($this->admin);
});

function onboardingData(): array
{
    return [
        'airline_icao'    => 'ONB',
        'airline_name'    => 'Onboard Air',
        'airline_country' => 'us',
    ];
}

it('opens the onboarding wizard over the dashboard', function (): void {
    Livewire::test(Dashboard::class)
        ->call('mountDefaultActions')
        ->assertSet('mountedActions.0.name', 'onboarding');
});

it('saves the airline and completes setup from the dashboard modal', function (): void {
    Livewire::test(Dashboard::class)
        ->callAction('onboarding', onboardingData())
        ->assertHasNoActionErrors();

    $airline = Airline::query()->where('icao', 'ONB')->firstOrFail();

    expect($this->admin->refresh()->airline_id)->toBe($airline->id)
        ->and(setting('general.setup_completed'))->toBeTrue();
});

it('requires the airline fields in the dashboard modal', function (): void {
    Livewire::test(Dashboard::class)
        ->callAction('onboarding', ['airline_icao' => '', 'airline_name' => '', 'airline_country' => null])
        ->assertHasActionErrors(['airline_icao' => 'required', 'airline_name' => 'required', 'airline_country' => 'required']);

    expect(setting('general.setup_completed'))->toBeFalse();
});

it('renders the dashboard without widgets until setup is complete', function (): void {
    Livewire::test(Dashboard::class)->assertDontSeeHtml('gs-id=');

    updateSetting('general.setup_completed', true);

    Livewire::test(Dashboard::class)->assertSeeHtml('gs-id=');
});

it('cannot be dismissed until setup is complete', function (): void {
    $dismissible = fn (Action $action): bool => $action->hasModalCloseButton()
        || $action->isModalClosedByEscaping()
        || $action->getModalCancelAction() instanceof Action;

    Livewire::test(Dashboard::class)
        ->assertActionExists('onboarding', fn (Action $action): bool => !$dismissible($action));

    updateSetting('general.setup_completed', true);

    Livewire::test(Dashboard::class)->assertActionExists('onboarding', $dismissible);
});
