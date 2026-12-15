<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\URL;
use Opcodes\LogViewer\LogFile;
use Spatie\Permission\Models\Permission;

test('file logs are JSON lines with a structured exception, and the admin log viewer reads them', function (): void {
    $path = storage_path('framework/testing/json-log-'.uniqid().'.log');
    config(['logging.channels.json_probe' => [...config('logging.channels.single'), 'path' => $path]]);

    Log::channel('json_probe')->error('boom happened', ['exception' => new RuntimeException('boom')]);

    $record = json_decode(trim((string) file_get_contents($path)), true, flags: JSON_THROW_ON_ERROR);
    $logs = new LogFile($path)->logs()->get();
    unlink($path);

    expect($record['level_name'])->toBe('ERROR')
        ->and($record['context']['exception']['class'])->toBe(RuntimeException::class)
        ->and($record['context']['exception']['trace'])->not->toBeEmpty()
        ->and($logs)->toHaveCount(1)
        ->and($logs[0]->message)->toBe('boom happened')
        ->and($logs[0]->level)->toBe('ERROR')
        ->and($logs[0]->context['exception']['message'])->toBe('boom');
});

test('the log viewer reads our log files whatever their name and format', function (string $name): void {
    $directory = storage_path('framework/testing/logs-'.uniqid());
    File::ensureDirectoryExists($directory);
    $path = $directory.'/'.$name;
    File::put($path, implode("\n", [
        '[2026-12-13 10:00:00] production.ERROR: from the old version',
        '#0 /app/Stack.php(1): trace()',
        '{"message":"from the new version","context":{"pirep":"abc"},"level":300,"level_name":"WARNING","channel":"production","datetime":"2026-12-13T20:00:00+00:00","extra":{}}',
        '{"message":"and another","context":[],"level":200,"level_name":"INFO","channel":"production","datetime":"2026-12-13T20:00:01+00:00","extra":[]}',
    ])."\n");

    // Octane drops scoped services between requests.
    app()->forgetScopedInstances();
    $logs = new LogFile($path)->logs()->get();
    File::deleteDirectory($directory);

    expect(array_column($logs, 'message'))->toBe(['from the old version', 'from the new version', 'and another'])
        ->and(array_column($logs, 'level'))->toBe(['ERROR', 'WARNING', 'INFO'])
        ->and($logs[1]->context)->toBe(['pirep' => 'abc'])
        ->and($logs[1]->extra['environment'])->toBe('production');
})->with(['laravel.log', 'laravel-2026-12-13.log', 'cron-2026-12-13.log']);

test('only users who can view logs get them, and nothing may cache them', function (): void {
    $path = storage_path('logs/laravel-access-'.uniqid().'.log');
    File::put($path, '{"message":"a private line","context":[],"level":400,"level_name":"ERROR","channel":"testing","datetime":"2026-12-13T20:00:00+00:00","extra":[]}'."\n");

    try {
        $file = new LogFile($path)->identifier;
        $logs = '/admin/log-viewer/api/logs?file='.$file;
        $download = URL::temporarySignedRoute('log-viewer.files.download', now()->addMinute(), ['fileIdentifier' => $file]);
        $urls = ['/admin/log-viewer', '/admin/log-viewer/api/files', '/admin/log-viewer/api/folders', $logs, '/admin/log-viewer/api/logs?query=private', $download];

        foreach ($urls as $url) {
            $this->getJson($url)->assertForbidden()->assertDontSee('a private line');
        }

        $this->actingAs(User::factory()->create());
        foreach ($urls as $url) {
            $this->getJson($url)->assertForbidden()->assertDontSee('a private line');
        }

        Permission::findOrCreate('view-logs', 'web');
        $this->actingAs(User::factory()->create()->givePermissionTo('view-logs'));

        $response = $this->getJson($logs)->assertOk()->assertJsonPath('logs.0.message', 'a private line');
        expect($response->headers->get('Cache-Control'))->toContain('no-store')
            ->and($this->get('/admin/log-viewer')->assertOk()->headers->get('Cache-Control'))->toContain('no-store')
            ->and($this->get($download)->assertOk()->headers->get('Cache-Control'))->toContain('no-store');
    } finally {
        File::delete($path);
    }
});
