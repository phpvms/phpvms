<?php

declare(strict_types=1);
use Illuminate\Foundation\Application;

/*
 * Build step: refresh the bundled SimBrief data before packaging.
 * A failed or unexpected answer keeps the committed copy, so this never fails a build.
 *
 * Usage: php bin/fetch-simbrief-data.php [target dir]
 */

$root = dirname(__DIR__);
require $root.'/vendor/autoload.php';

// The config file calls storage_path() and friends
new Application($root);
$config = require $root.'/config/phpvms.php';
$target = $argv[1] ?? $root.'/database/seeders/data';

// Every key the importers in SimBriefService read
$has = static fn (mixed $row, string ...$keys): bool => is_array($row)
    && array_all($keys, static fn (string $key): bool => isset($row[$key]));

$feeds = [
    'airframes' => static fn (array $json): bool => $json !== [] && array_all(
        $json,
        static fn (mixed $ac): bool => $has($ac, 'aircraft_icao', 'aircraft_name', 'airframes')
            && is_array($ac['airframes'])
            && array_all(
                $ac['airframes'],
                static fn (mixed $af): bool => $has($af, 'airframe_icao', 'airframe_name', 'airframe_comments', 'airframe_id', 'airframe_options')
                    && ($af['airframe_id'] == false || isset($af['pilot_id']))
            )
    ),
    'layouts' => static fn (array $json): bool => !empty($json['layouts'])
        && is_array($json['layouts'])
        && array_all($json['layouts'], static fn (mixed $layout): bool => $has($layout, 'id', 'name_short', 'name_long')),
];

foreach ($feeds as $name => $valid) {
    $body = @file_get_contents($config["simbrief_{$name}_url"], false, stream_context_create(['http' => ['timeout' => 30]]));
    $json = $body === false ? null : json_decode($body, true);
    $file = "{$target}/simbrief_{$name}.json";

    // Rename, so a failed write cannot leave half a file behind
    if (is_array($json) && $valid($json) && @file_put_contents($file.'.tmp', $body) === strlen($body) && rename($file.'.tmp', $file)) {
        echo "SimBrief {$name}: downloaded".PHP_EOL;

        continue;
    }

    @unlink($file.'.tmp');
    echo "::warning::SimBrief {$name}: download failed, packaging the committed copy".PHP_EOL;
}
