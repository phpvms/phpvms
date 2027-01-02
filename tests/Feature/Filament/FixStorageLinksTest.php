<?php

declare(strict_types=1);

use App\Features\Addons\AddonRegistry;
use App\Features\Addons\Support\AddonAssetLinker;
use App\Filament\Pages\Maintenance;
use App\Models\Addon;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\File;
use Livewire\Livewire;

beforeEach(function (): void {
    Addon::query()->delete();
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());

    // A web folder and storage of our own: the repair moves real folders around.
    $this->work = sys_get_temp_dir().'/storage-links-'.uniqid('', true);
    $this->storagePath = storage_path();
    File::ensureDirectoryExists($this->work.'/public');
    File::ensureDirectoryExists($this->work.'/storage/app/public');
    File::ensureDirectoryExists($this->work.'/storage/framework');
    app()->usePublicPath($this->work.'/public');
    app()->useStoragePath($this->work.'/storage');

    Config::set('filesystems.links', [$this->work.'/public/storage' => $this->work.'/storage/app/public']);
    Config::set('addons.paths.assets', $this->work.'/storage/app/public/ext');
    app()->forgetInstance(AddonAssetLinker::class);
    app()->forgetInstance(AddonRegistry::class);
});

afterEach(function (): void {
    app()->useStoragePath($this->storagePath);
    File::deleteDirectory($this->work);
});

it('moves a real folder out of the web folder and links storage in its place', function (): void {
    File::ensureDirectoryExists($this->work.'/public/storage');
    File::put($this->work.'/public/storage/upload.txt', 'mine');

    Livewire::test(Maintenance::class)->callAction('fixStorageLinks')->assertNotified();

    $moved = File::glob($this->work.'/storage/app/storage-old-*');
    expect($moved)->toHaveCount(1)
        ->and(file_get_contents($moved[0].'/upload.txt'))->toBe('mine')
        ->and(is_link($this->work.'/public/storage'))->toBeTrue()
        ->and(realpath($this->work.'/public/storage'))->toBe(realpath($this->work.'/storage/app/public'));
});

it("brings back the addon links, keeping a folder that took a link's place", function (): void {
    $addon = $this->work.'/demo';
    File::ensureDirectoryExists($addon.'/public');
    File::put($addon.'/public/app.css', 'body{}');
    Addon::factory()->create(['name' => 'Demo', 'path' => $addon, 'enabled' => true]);
    File::ensureDirectoryExists($this->work.'/storage/app/public/ext/demo');
    File::put($this->work.'/storage/app/public/ext/demo/upload.txt', 'mine');

    Livewire::test(Maintenance::class)->callAction('fixStorageLinks')->assertNotified();

    expect(file_get_contents($this->work.'/public/storage/ext/demo/app.css'))->toBe('body{}')
        ->and(File::glob($this->work.'/storage/app/demo-old-*/upload.txt'))->toHaveCount(1);
});

it('offers no storage link repair on managed hosting', function (): void {
    Config::set('phpvms.managed', true);

    Livewire::test(Maintenance::class)
        ->assertSee(__('filament.maintenance_clear_cache'))
        ->assertDontSee(__('filament.maintenance_fix_storage_links'))
        ->assertActionHidden('fixStorageLinks');
});

it('names a moved folder even when a later addon fails', function (): void {
    File::ensureDirectoryExists($this->work.'/demo/public');
    Addon::factory()->create(['name' => 'Demo', 'path' => $this->work.'/demo', 'enabled' => true]);
    // A name with a slash is refused as a link name, after Demo has been linked.
    Addon::factory()->create(['name' => 'bad/name', 'path' => $this->work.'/demo', 'enabled' => true]);
    File::ensureDirectoryExists($this->work.'/storage/app/public/ext/demo');

    Livewire::test(Maintenance::class)->callAction('fixStorageLinks');

    app(NotificationMailbox::class)->flush();
    $notifications = new Notifications();
    $notifications->mount();
    $notifications->pullNotifications();

    $notification = $notifications->notifications->first();

    expect($notification->getTitle())->toBe(__('filament.maintenance_storage_links_failed'))
        ->and($notification->getBody())->toContain($this->work.'/storage/app/demo-old-');
});
