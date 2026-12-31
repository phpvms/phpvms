<?php

declare(strict_types=1);

use App\Features\Setup\Actions\ResolveSiteState;
use App\Features\Setup\Enums\SiteState;
use App\Features\Setup\Steps\Preflight;
use App\Features\Setup\Support\StepContext;
use App\Support\InstallMarker;
use Illuminate\Support\Facades\DB;

test('setup creates a missing SQLite file for a new install only', function (): void {
    $file = sys_get_temp_dir().'/phpvms-new-'.uniqid().'.sqlite';
    $default = config('database.default');
    config([
        'database.default'              => 'new_site',
        'database.connections.new_site' => ['driver' => 'sqlite', 'database' => $file],
        'app.maintenance.driver'        => 'file',
    ]);
    $preflight = fn () => new Preflight()->run(new StepContext(true, static fn (): null => null, static fn (): null => null));

    try {
        expect(app(ResolveSiteState::class)->handle())->toBe(SiteState::Install);

        app(InstallMarker::class)->write();
        $preflight();
        expect($file)->not->toBeFile();

        app(InstallMarker::class)->remove();
        $preflight();
        expect($file)->toBeFile();
    } finally {
        DB::purge('new_site');
        config(['database.default' => $default]);
        app(InstallMarker::class)->remove();
        @unlink($file);
    }
});
