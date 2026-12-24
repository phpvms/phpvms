<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Process;

// disable_functions only applies at startup, so this needs its own PHP process. It reads no .env and no database.
test('a server without proc_open fails the requirements', function (): void {
    $script = <<<'PHP'
        require 'vendor/autoload.php';
        new Illuminate\Foundation\Application(getcwd())->instance('config', new Illuminate\Config\Repository([
            'phpvms' => ['installer' => ['php_version' => '8.0', 'extensions' => [], 'permissions' => []]],
        ]));
        echo json_encode(new App\Features\Setup\Support\Requirements()->failures());
        PHP;

    $output = Process::path(base_path())
        ->run([PHP_BINARY, '-d', 'disable_functions=proc_open', '-r', $script])
        ->throw()
        ->output();

    expect(json_decode($output, true))->toContain('PHP function missing: proc_open (remove it from disable_functions)');
});
