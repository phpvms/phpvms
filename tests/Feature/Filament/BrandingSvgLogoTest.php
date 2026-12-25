<?php

declare(strict_types=1);

use App\Features\Assets\AssetService;
use App\Filament\Pages\Branding;
use App\Models\Asset;
use App\Models\Role;
use App\Models\User;
use App\Support\Branding as BrandingSupport;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;

it('takes a wide SVG logo and still holds a PNG logo to 1:1', function (): void {
    Filament::setCurrentPanel('admin');
    $this->seed(RolesPermissionsSeeder::class);
    fakeAssetDisks();
    $this->actingAs(createAdminUser());

    Livewire::test(Branding::class)
        ->set('data.logo', UploadedFile::fake()->image('logo.png', 64, 32))
        ->assertHasErrors('data.logo');

    expect(Asset::query()->count())->toBe(0);

    Livewire::test(Branding::class)
        ->set('data.logo', UploadedFile::fake()->createWithContent('logo.svg', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 10"><rect width="20" height="10"/></svg>'));

    expect(app(AssetService::class)->find(Asset::SLOT_BRANDING, BrandingSupport::KEY_LOGO)?->content_type)->toBe('image/svg+xml');
});

it('does not let view-only staff change branding', function (): void {
    Filament::setCurrentPanel('admin');
    fakeAssetDisks();
    $this->seed(RolesPermissionsSeeder::class);
    $role = Role::create(['name' => 'viewer', 'guard_name' => 'web']);
    $role->givePermissionTo(['view:dashboard', 'view:branding']);

    $user = User::factory()->create();
    $user->assignRole($role);
    $this->actingAs($user);

    Livewire::test(Branding::class)->call('runAutosave')->assertForbidden();
});
