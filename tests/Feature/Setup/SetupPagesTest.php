<?php

declare(strict_types=1);

use App\Models\News;
use Database\Seeders\RolesPermissionsSeeder;

it('shows the real news on the homepage and hides the section without any', function (): void {
    updateSetting('general.theme', 'airside');
    createAdminUser();

    $this->get('/')->assertOk()->assertDontSee('page-sections-news-title');

    News::factory()->create(['subject' => 'A real headline']);

    $this->get('/')->assertOk()->assertSee('A real headline');
});

it('sends the phpvms 7 installer address to the installer before any table exists', function (): void {
    $default = config('database.default');
    config([
        'database.connections.empty' => ['driver' => 'sqlite', 'database' => ':memory:'],
        'database.default'           => 'empty',
    ]);
    Cache::flush();

    $response = $this->get('/system/install');
    // RefreshDatabase rolls back the default connection after the test.
    config(['database.default' => $default]);

    $response->assertRedirect('/admin/install');
});

it('lands an admin of a site that is not set up on the wizard page', function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    updateSetting('general.setup_completed', false);
    $this->actingAs(createAdminUser(['airline_id' => null]));

    $this->get('/admin')->assertRedirect(url('/admin/setup'));
    $this->get('/admin/setup')->assertOk()->assertSee(__('installer.setup_wizard.title'));
});
