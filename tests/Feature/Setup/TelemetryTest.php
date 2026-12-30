<?php

declare(strict_types=1);

use App\Filament\Pages\Dashboard;
use App\Services\VersionService;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->admin = createAdminUser();
    $this->actingAs($this->admin);
    Filament::setCurrentPanel('admin');

    Http::preventStrayRequests();
    Http::fake();
});

function inProduction(): void
{
    app()->detectEnvironment(fn (): string => 'production');
}

function finishWizard(array $data = []): void
{
    updateSetting('general.setup_completed', false);

    $wizard = Livewire::test(Dashboard::class)
        ->mountAction('onboarding')
        ->fillForm(['airline_icao' => 'TEL', 'airline_name' => 'Telemetry Air', 'airline_country' => 'us', ...$data]);

    // Only now: Filament's test helpers need the testing environment.
    inProduction();

    $wizard->callMountedAction()->assertHasNoActionErrors();
}

// Without the shared pending-work filter: the test database records no data migrations.
function scheduledCheck(): void
{
    $event = collect(app(Schedule::class)->events())->firstOrFail(fn (Event $event): bool => $event->description === 'telemetry');

    $event->run(app());
}

it('reports the versions when the setup wizard is finished', function (): void {
    finishWizard();

    Http::assertSentCount(1);
    [[$request]] = Http::recorded()->all();

    expect($request->url())->toEndWith('/v1/telemetry')
        ->and($request['db_version'])->toMatch('/^\d+(\.\d+){1,3}$/')
        ->and(Arr::except($request->data(), 'db_version'))->toBe([
            'site_id' => DB::table('kvp')->where('key', 'telemetry.site_id')->value('value'),
            'event'   => 'install',
            'version' => app(VersionService::class)->getCurrentVersion(),
            'php'     => PHP_MAJOR_VERSION.'.'.PHP_MINOR_VERSION.'.'.PHP_RELEASE_VERSION,
            'db_type' => DB::connection()->getDriverName(),
        ]);
});

it('sends nothing when telemetry is switched off in the wizard', function (): void {
    finishWizard(['general' => ['telemetry' => false]]);

    Http::assertNothingSent();
});

it('reports an update once for each new version', function (): void {
    DB::table('kvp')->insert(['key' => 'telemetry.version', 'value' => '7.0.0']);

    inProduction();

    scheduledCheck();
    scheduledCheck();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request['event'] === 'update');
});

it('does not fail the scheduled check when the API cannot be reached', function (): void {
    Http::swap(new Factory());
    Http::fake(fn () => Http::failedConnection());

    inProduction();

    scheduledCheck();

    Http::assertSentCount(1);
});

it('pings once the last message is 14 days old', function (): void {
    inProduction();
    // The last minute of the day, so every site's own minute has passed.
    $this->travelTo(today()->setTime(23, 59));
    DB::table('kvp')->insert([
        ['key' => 'telemetry.version', 'value' => app(VersionService::class)->getCurrentVersion()],
        ['key' => 'telemetry.sent_at', 'value' => now()->toIso8601String()],
    ]);

    $this->travel(13)->days();
    scheduledCheck();
    Http::assertNothingSent();

    // Due at the site's first minute at which the message is 14 days old.
    $this->travel(2)->days();
    scheduledCheck();

    Http::assertSentCount(1);
    Http::assertSent(fn (Request $request): bool => $request['event'] === 'ping');
});
