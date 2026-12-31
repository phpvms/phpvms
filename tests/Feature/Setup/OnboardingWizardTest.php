<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use App\Filament\Setup\OnboardingWizard;
use App\Filament\Setup\SetupAirline;
use App\Models\Airline;
use App\Models\Permission;
use App\Models\User;
use App\Services\SettingService;
use Database\Seeders\RolesPermissionsSeeder;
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

it('requires the airline fields', function (): void {
    Livewire::test(SetupAirline::class)
        ->fillForm(['airline_icao' => '', 'airline_name' => '', 'airline_country' => null])
        ->call('save')
        ->assertHasFormErrors(['airline_icao' => 'required', 'airline_name' => 'required', 'airline_country' => 'required']);

    expect(setting('general.setup_completed'))->toBeFalse();
});

it('renders the dashboard without widgets until setup is complete', function (): void {
    Livewire::test(Dashboard::class)->assertDontSeeHtml('gs-id=');

    updateSetting('general.setup_completed', true);

    Livewire::test(Dashboard::class)->assertSeeHtml('gs-id=');
});

it('prefills every setting step with the current values', function (): void {
    updateSetting('general.site_name', 'Current Air');
    updateSetting('units.currency', 'EUR');
    updateSetting('pilots.auto_accept', false);

    Livewire::test(SetupAirline::class)
        ->assertSchemaStateSet([
            'general.site_name'  => 'Current Air',
            'units.currency'     => 'EUR',
            'pilots.auto_accept' => false,
            'general.theme'      => setting('general.theme'),
        ]);
});

it('saves the wizard settings with the airline', function (): void {
    Livewire::test(SetupAirline::class)
        ->fillForm([
            ...onboardingData(),
            'general'  => ['site_name' => 'Wizard Air', 'admin_email' => 'ops@example.com', 'invite_only_registrations' => true],
            'units'    => ['currency' => 'GBP', 'distance' => 'km'],
            'pilots'   => ['auto_accept' => false],
            'branding' => ['brand_color' => 'emerald'],
        ])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(setting('general.setup_completed'))->toBeTrue()
        ->and(setting('general.site_name'))->toBe('Wizard Air')
        ->and(setting('general.admin_email'))->toBe('ops@example.com')
        ->and(setting('general.invite_only_registrations'))->toBeTrue()
        ->and(setting('units.currency'))->toBe('GBP')
        ->and(setting('pilots.auto_accept'))->toBeFalse()
        ->and(setting('branding.brand_color'))->toBe('emerald');
});

it('rolls back the settings already written when a later save fails', function (): void {
    updateSetting('general.site_name', 'Before');

    // storeMany() runs for real; only the final setup_completed write fails.
    $settings = Mockery::mock(app(SettingService::class));
    $settings->shouldReceive('store')->with('general.setup_completed', true)->once()->andThrow(new RuntimeException('flag failed'));
    app()->instance(SettingService::class, $settings);

    Livewire::test(SetupAirline::class)
        ->fillForm([...onboardingData(), 'general' => ['site_name' => 'After']])
        ->call('save')
        ->assertNotified(__('installer.setup_wizard.failed'));

    expect(setting('general.site_name'))->toBe('Before')
        ->and(setting('general.setup_completed'))->toBeFalse()
        ->and(Airline::query()->where('icao', 'ONB')->exists())->toBeFalse();
});

it('does not let a dashboard viewer save the wizard', function (): void {
    Permission::firstOrCreate(['name' => 'view:dashboard', 'guard_name' => 'web']);
    $viewer = User::factory()->create(['airline_id' => null]);
    $viewer->givePermissionTo('view:dashboard');
    $this->actingAs($viewer);

    Livewire::test(SetupAirline::class)->assertForbidden();

    expect(OnboardingWizard::complete(onboardingData()))->toBeFalse()
        ->and(Airline::query()->where('icao', 'ONB')->exists())->toBeFalse()
        ->and(setting('general.setup_completed'))->toBeFalse();
});

it('shows the five steps in order', function (): void {
    $labels = collect(OnboardingWizard::steps())->map->getLabel()->all();

    expect($labels)->toBe([
        __('installer.setup_wizard.steps.airline'),
        __('installer.setup_wizard.steps.site'),
        __('installer.setup_wizard.steps.units'),
        __('installer.setup_wizard.steps.pilots'),
        __('installer.setup_wizard.steps.look'),
    ]);
});

it('shows a notice on the dashboard while registrations are off', function (): void {
    updateSetting('general.setup_completed', true);
    updateSetting('general.disable_registrations', true);

    $this->get(Dashboard::getUrl())->assertOk()->assertSee(__('filament.dashboard.registrations_off'));

    updateSetting('general.disable_registrations', false);

    $this->get(Dashboard::getUrl())->assertOk()->assertDontSee(__('filament.dashboard.registrations_off'));
});
