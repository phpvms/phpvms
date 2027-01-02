<?php

declare(strict_types=1);

namespace App\Bootstrap;

use App\Exceptions\BrokenEnvironment;
use Dotenv\Exception\InvalidFileException;
use Illuminate\Foundation\Bootstrap\LoadEnvironmentVariables as BaseLoadEnvironmentVariables;

/**
 * Laravel answers an unparsable .env with a blank 500.
 */
final class LoadEnvironmentVariables extends BaseLoadEnvironmentVariables
{
    protected function writeErrorAndDie(InvalidFileException $e): never
    {
        if (PHP_SAPI === 'cli') {
            parent::writeErrorAndDie($e);
        }

        // The parser's message quotes the value, so it goes to the server log only.
        error_log('phpvms cannot start: '.$e->getMessage());
        http_response_code(503);

        if (app('request')->is('api/*')) {
            header('Content-Type: application/problem+json');
            echo json_encode([
                'title'   => 'phpvms cannot start',
                'details' => BrokenEnvironment::UNPARSABLE,
                'status'  => 503,
                'error'   => ['status' => 503, 'message' => BrokenEnvironment::UNPARSABLE],
            ]);
        } else {
            header('Content-Type: text/html; charset=utf-8');
            echo BrokenEnvironment::page(BrokenEnvironment::UNPARSABLE);
        }

        exit(1);
    }
}
