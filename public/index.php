<?php

use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

define('LARAVEL_START', microtime(true));

// phpvms is one folder up, or in `phpvms/` next to this folder (shared hosting).
$base = is_file(__DIR__.'/../bootstrap/app.php') ? __DIR__.'/..' : __DIR__.'/../phpvms';

// Determine if the application is in maintenance mode...
if (file_exists($maintenance = $base.'/storage/framework/maintenance.php')) {
    require $maintenance;
}

// Register the Composer autoloader...
require $base.'/vendor/autoload.php';

// Bootstrap Laravel and handle the request...
/** @var Application $app */
$app = require_once $base.'/bootstrap/app.php';

if (realpath(__DIR__) !== realpath($base.'/public')) {
    $app->usePublicPath(__DIR__);
}

$app->handleRequest(Request::capture());
