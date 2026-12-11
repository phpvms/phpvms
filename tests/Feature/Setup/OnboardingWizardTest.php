<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use App\Filament\Setup\OnboardingWizard;
use App\Models\Airline;
use App\Services\AirlineService;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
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

it('prefills every setting step with the current values', function (): void {
    updateSetting('general.site_name', 'Current Air');
    updateSetting('units.currency', 'EUR');
    updateSetting('pilots.auto_accept', false);

    Livewire::test(Dashboard::class)
        ->mountAction('onboarding')
        ->assertActionDataSet([
            'general.site_name'  => 'Current Air',
            'units.currency'     => 'EUR',
            'pilots.auto_accept' => false,
            'general.theme'      => setting('general.theme'),
        ]);
});

it('saves the wizard settings with the airline', function (): void {
    Livewire::test(Dashboard::class)
        ->callAction('onboarding', [
            ...onboardingData(),
            'general'  => ['site_name' => 'Wizard Air', 'admin_email' => 'ops@example.com', 'invite_only_registrations' => true],
            'units'    => ['currency' => 'GBP', 'distance' => 'km'],
            'pilots'   => ['auto_accept' => false],
            'branding' => ['brand_color' => 'emerald'],
        ])
        ->assertHasNoActionErrors();

    expect(setting('general.setup_completed'))->toBeTrue()
        ->and(setting('general.site_name'))->toBe('Wizard Air')
        ->and(setting('general.admin_email'))->toBe('ops@example.com')
        ->and(setting('general.invite_only_registrations'))->toBeTrue()
        ->and(setting('units.currency'))->toBe('GBP')
        ->and(setting('pilots.auto_accept'))->toBeFalse()
        ->and(setting('branding.brand_color'))->toBe('emerald');
});

it('keeps the settings unchanged when the airline cannot be saved', function (): void {
    updateSetting('general.site_name', 'Before');

    $airlines = Mockery::mock(AirlineService::class);
    $airlines->shouldReceive('createAirline')->andThrow(new RuntimeException('airline failed'));
    app()->instance(AirlineService::class, $airlines);

    Livewire::test(Dashboard::class)
        ->callAction('onboarding', [...onboardingData(), 'general' => ['site_name' => 'After']]);

    expect(setting('general.site_name'))->toBe('Before')
        ->and(setting('general.setup_completed'))->toBeFalse();
});

it('shows the six steps in order', function (): void {
    $labels = collect(OnboardingWizard::steps())->map->getLabel()->all();

    expect($labels)->toBe([
        __('installer.setup_wizard.steps.airline'),
        __('installer.setup_wizard.steps.site'),
        __('installer.setup_wizard.steps.units'),
        __('installer.setup_wizard.steps.pilots'),
        __('installer.setup_wizard.steps.look'),
        __('installer.setup_wizard.steps.next'),
    ]);
});

it('shows the start date format and opens the calendar from its icon', function (): void {
    Livewire::test(Dashboard::class)
        ->mountAction('onboarding')
        ->assertSchemaComponentExists(
            'general.start_date',
            null,
            fn (DatePicker $picker): bool => $picker->getPlaceholder() === 'MMM D, YYYY'
                && str_contains((string) $picker->getExtraAttributes()['x-on:focus-input.stop'], 'trigger.click()'),
        );
});

it('leaves the pilot ID fields and the custom colour out of the wizard', function (): void {
    Livewire::test(Dashboard::class)
        ->mountAction('onboarding')
        ->assertSchemaComponentExists('pilots.auto_accept')
        ->assertSchemaComponentDoesNotExist('pilots.id_code')
        ->assertSchemaComponentDoesNotExist('pilots.id_length')
        ->assertSchemaComponentExists('branding.brand_color')
        ->assertSchemaComponentDoesNotExist('branding.custom_color');
});

it('shows a notice on the dashboard while registrations are off', function (): void {
    updateSetting('general.setup_completed', true);
    updateSetting('general.disable_registrations', true);

    $this->get(Dashboard::getUrl())->assertOk()->assertSee(__('filament.dashboard.registrations_off'));

    updateSetting('general.disable_registrations', false);

    $this->get(Dashboard::getUrl())->assertOk()->assertDontSee(__('filament.dashboard.registrations_off'));
});
