<?php

declare(strict_types=1);

namespace App\Exceptions;

/**
 * phpvms cannot start because of its .env. English only: it can run before config and translations exist.
 * Never put a value, a line of the file or a server path in these messages.
 */
final class BrokenEnvironment
{
    public const string UNPARSABLE = 'The .env file cannot be parsed. Put quotes around values that contain spaces or special characters, for example APP_NAME="My Virtual Airline".';

    public static function missingKeyReason(): string
    {
        $file = app()->environmentFilePath();

        return match (true) {
            !is_file($file)     => 'The .env file is missing. Create it in the phpvms folder, or set APP_KEY in the server environment.',
            !is_readable($file) => 'The web server cannot read the .env file. Give the web server user permission to read it.',
            default             => 'The .env file has no APP_KEY. Add an APP_KEY to it.',
        };
    }

    public static function page(string $message): string
    {
        // extract() rather than locals: Rector cannot see the view reading them, and removes the parameter.
        extract([
            'locale'  => 'en',
            'title'   => 'phpvms cannot start',
            'message' => $message,
            'link'    => [
                'url'  => 'https://docs.phpvms.net/v8/getting-started/configuration/config-generator',
                'text' => 'Create a configuration file',
            ],
        ]);

        ob_start();
        require resource_path('views/system/errors/database_error.php');

        return (string) ob_get_clean();
    }
}
