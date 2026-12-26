<?php

declare(strict_types=1);

/*
 * For the index.php of a phpvms 7 split layout (public_html next to phpvms),
 * which requires this file and calls $app->setPublicPath(). Do not delete.
 */

use Illuminate\Foundation\Application;

require_once __DIR__.'/../vendor/autoload.php';

Application::macro('setPublicPath', fn (string $path) => $this->usePublicPath($path));
