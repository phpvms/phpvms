<?php

declare(strict_types=1);

use App\Exceptions\PurchaseRefused;
use App\Models\File;
use App\Models\User;
use App\Services\PurchaseService;
use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__, 2).'/vendor/autoload.php';

$payload = json_decode(base64_decode((string) stream_get_contents(STDIN), true), true, flags: JSON_THROW_ON_ERROR);
$database = $payload['connection'];
$environment = [
    'APP_ENV'          => 'testing',
    'CACHE_STORE'      => 'array',
    'SESSION_DRIVER'   => 'array',
    'QUEUE_CONNECTION' => 'sync',
    'DB_CONNECTION'    => $database['driver'],
    'DB_URL'           => $database['url'] ?? '',
    'DB_HOST'          => $database['host'] ?? '',
    'DB_PORT'          => (string) ($database['port'] ?? ''),
    'DB_DATABASE'      => $database['database'] ?? '',
    'DB_USERNAME'      => $database['username'] ?? '',
    'DB_PASSWORD'      => $database['password'] ?? '',
];

foreach ($environment as $key => $value) {
    putenv($key.'='.$value);
    $_ENV[$key] = $value;
    $_SERVER[$key] = $value;
}

$app = require dirname(__DIR__, 2).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
config(['phpvms.kvp_storage_path' => $payload['kvp']]);

touch($payload['ready']);
$deadline = microtime(true) + 30;
while (!file_exists($payload['go'])) {
    if (microtime(true) > $deadline) {
        exit(1);
    }

    usleep(1000);
}

$attempt = $payload['attempt'];

try {
    $file = File::query()->findOrFail($attempt['file']);
    app(PurchaseService::class)->buy(User::query()->findOrFail($attempt['user']), $file, (int) $file->price);
    $result = ['status' => 'bought', 'type' => null];
} catch (PurchaseRefused $refused) {
    $result = ['status' => 'refused', 'type' => $refused->reason->name];
} catch (Throwable $throwable) {
    $result = ['status' => 'failed', 'type' => $throwable::class];
}

file_put_contents($payload['result'], json_encode($result, JSON_THROW_ON_ERROR));
