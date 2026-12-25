<?php

declare(strict_types=1);

use App\Features\Addons\AddonAutoLoader;
use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Sources\AddonSource;
use App\Features\Addons\Support\BootCache;
use App\Features\Addons\Support\TimeLimit;
use App\Models\Addon;
use App\Models\User;
use App\Services\CronService;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Modules\AddonManager\Filament\Pages\Addons as AddonsPage;
use Modules\AddonManager\Jobs\InstallAddonJob;
use Modules\AddonManager\Support\InstallProgress;

beforeEach(function (): void {
    Cache::flush();
    app(BootCache::class)->delete();
    $this->artisan('phpvms:addons-prime')->assertSuccessful();
    app(AddonAutoLoader::class)->register(app());
});

it('says on the card why an update failed', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    Addon::factory()->create(['name' => 'ACARS', 'registry_id' => 'acme/acars', 'version' => '0.9.11', 'enabled' => true]);

    Http::fake([
        '*/packages' => Http::response(['data' => [['registry_id' => 'acme/acars', 'name' => 'ACARS', 'version' => '0.9.12', 'release_id' => 'r1']]]),
        '*'          => Http::response('', 500),
    ]);

    Livewire::test(AddonsPage::class)
        ->callAction(TestAction::make('install')->table('acme/acars'));

    Livewire::test(AddonsPage::class)
        ->assertSee('The registry could not mint a download (HTTP 500).');
});

it('stays on the tab and shows why a fresh install failed, in the details too', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    Http::fake([
        '*/packages' => Http::response(['data' => [['registry_id' => 'acme/acars', 'name' => 'ACARS', 'version' => '0.9.12', 'release_id' => 'r1']]]),
        '*'          => Http::response('', 500),
    ]);

    Livewire::test(AddonsPage::class)
        ->set('activeTab', 'all')
        ->callAction(TestAction::make('install')->table('acme/acars'))
        ->assertRedirect(AddonsPage::getUrl(['tab' => 'all']));

    Livewire::withQueryParams(['tab' => 'all'])->test(AddonsPage::class)
        ->mountAction(TestAction::make('peek')->table('acme/acars'))
        ->assertMountedActionModalSee('The registry could not mint a download (HTTP 500).');
});

it('loads the page again after a sync install, without navigate', function (?string $installed): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    if ($installed !== null) {
        Addon::factory()->create(['name' => 'ACARS', 'registry_id' => 'acme/acars', 'version' => $installed, 'enabled' => true]);
    }

    Http::fake(['*' => Http::response(['data' => [['registry_id' => 'acme/acars', 'name' => 'ACARS', 'version' => '0.9.12', 'release_id' => 'r1']]])]);
    Bus::fake();

    $page = Livewire::test(AddonsPage::class)
        ->set('activeTab', $installed === null ? 'all' : 'installed')
        ->callAction(TestAction::make('install')->table('acme/acars'))
        ->assertRedirect(AddonsPage::getUrl());

    // Livewire's navigate can serve a hover-prefetched copy of the old page.
    expect($page->effects)->not->toHaveKey('redirectUsingNavigate');
})->with(['fresh install' => null, 'update' => '0.9.11']);

it('loads the page again when an install left to the cron ends', function (string $status, array $query): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    Http::fake(['*' => Http::response(['data' => [['registry_id' => 'acme/acars', 'name' => 'ACARS', 'version' => '0.9.12', 'release_id' => 'r1']]])]);
    config(['queue.default' => 'database', 'phpvms.run_queued_jobs_in_cron' => true]);
    $this->mock(TimeLimit::class, fn ($mock) => $mock->shouldReceive('lift')->andReturn(30));
    $this->mock(CronService::class, fn ($mock) => $mock->shouldReceive('cronProblemExists')->andReturnFalse());
    Bus::fake();

    $page = Livewire::test(AddonsPage::class)
        ->set('activeTab', 'all')
        ->callAction(TestAction::make('install')->table('acme/acars'))
        ->assertNoRedirect()
        ->assertSeeHtml('wire:poll.5s');

    // What the cron's job writes.
    InstallProgress::set('acme/acars', $status, 100, 'Ended');

    $page->call('$refresh')->assertRedirect(AddonsPage::getUrl($query));
})->with([
    'installed' => ['done', []],
    'failed'    => ['error', ['tab' => 'all']],
]);

it('waits for an open dialog to close before it loads the page again', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    Http::fake(['*' => Http::response(['data' => [['registry_id' => 'acme/acars', 'name' => 'ACARS', 'version' => '0.9.12', 'release_id' => 'r1']]])]);

    // A direct install whose response was lost: the job is running and the confirm dialog is still open.
    InstallProgress::set('acme/acars', 'installing', 60, 'Installing…');
    $page = Livewire::test(AddonsPage::class)
        ->set('activeTab', 'all')
        ->mountAction(TestAction::make('install')->table('acme/acars'))
        ->call('recoverLostAction')
        ->assertActionNotMounted()
        ->mountAction(TestAction::make('peek')->table('acme/acars'));

    InstallProgress::set('acme/acars', 'done', 100, 'Installed.');

    $page->call('$refresh')
        ->assertNoRedirect()
        ->assertSeeHtml('wire:poll.5s')
        ->call('unmountAction')
        ->assertRedirect(AddonsPage::getUrl());
});

it('polls while an install runs, even when its card left the tab', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    // The row of a fresh install exists while it migrates, so Browse no longer lists it.
    Addon::factory()->create(['name' => 'ACARS', 'registry_id' => 'acme/acars', 'version' => '0.9.12', 'enabled' => true]);
    Http::fake(['*' => Http::response(['data' => [['registry_id' => 'acme/acars', 'name' => 'ACARS', 'version' => '0.9.12', 'release_id' => 'r1']]])]);
    InstallProgress::set('acme/acars', 'migrating', 85, 'Running migrations…');

    $page = Livewire::test(AddonsPage::class)->assertSeeHtml('wire:poll.5s');

    InstallProgress::set('acme/acars', 'done', 100, 'Installed');

    $page->call('$refresh')->assertDontSeeHtml('wire:poll.5s');
});

it('is not blocked for good by the lock of a killed install', function (): void {
    Http::fake(['*' => Http::response('', 500)]);
    $job = new InstallAddonJob('acme/acars', '0.9.12', false, User::factory()->create()->id);
    $lock = $job->middleware()[0];

    // A PHP fatal or a worker timeout skips the release.
    Cache::lock($lock->getLockKey($job), $lock->expiresAfter)->get();
    $this->travel(11)->minutes();

    Bus::dispatchSync($job);

    expect(InstallProgress::get('acme/acars'))->not->toBeNull();
});

it('lifts the time limit while an addon is fetched, and puts it back afterwards', function (): void {
    $source = new class() implements AddonSource
    {
        public ?string $limit = null;

        public function fetch(string $stagingDir): string
        {
            $this->limit = ini_get('max_execution_time');

            throw new RuntimeException('stop here');
        }
    };
    set_time_limit(60);

    try {
        expect(fn () => app(AddonRegistry::class)->install($source))->toThrow(RuntimeException::class, 'stop here')
            ->and($source->limit)->toBe('0');

        app()->terminate();

        expect(ini_get('max_execution_time'))->toBe('60');
    } finally {
        set_time_limit(0);
    }
});

it('runs an install directly unless a short time limit stays and the cron can take it', function (int $limit, bool $cronAlive, bool $direct): void {
    Bus::fake();
    config(['queue.default' => 'database', 'phpvms.run_queued_jobs_in_cron' => true]);
    $this->mock(TimeLimit::class, fn ($mock) => $mock->shouldReceive('lift')->andReturn($limit));
    $this->mock(CronService::class, fn ($mock) => $mock->shouldReceive('cronProblemExists')->andReturn(!$cronAlive));

    expect(InstallAddonJob::dispatchFor('acme/acars', '0.9.12', false, 1))->toBe($direct);
})->with([
    'no limit, or lifted'      => [0, true, true],
    'short limit, live cron'   => [30, true, false],
    'short limit, no cron'     => [30, false, true],
    'limit as long as the job' => [600, true, true],
]);
