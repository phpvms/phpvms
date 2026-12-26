<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;
use Symfony\Component\Process\ExecutableFinder;

test("the database backup dumps the site's own connection", function (): void {
    $name = 'backup-test-'.Str::random(8);
    $database = sys_get_temp_dir()."/{$name}.sqlite";
    $directory = storage_path("app/private/{$name}");
    new PDO("sqlite:{$database}")->exec('create table own_database_marker (id integer)');

    try {
        // A new process, so config is built from this environment.
        $result = Process::path(base_path())->env([
            'APP_NAME'                => $name,
            'BACKUP_DISKS'            => 'local',
            'BACKUP_ARCHIVE_PASSWORD' => false,
            'DB_CONNECTION'           => 'sqlite',
            'DB_DATABASE'             => $database,
            'DB_URL'                  => '',
            'DATABASE_URL'            => '',
        ])->run([PHP_BINARY, 'artisan', 'backup:run', '--only-db', '--disable-notifications', '--filename=db.zip']);

        expect($result->successful())->toBeTrue($result->output());

        $zip = new ZipArchive();
        $zip->open("{$directory}/db.zip");

        expect(gzdecode((string) $zip->getFromIndex(0)))->toContain('own_database_marker');
    } finally {
        File::delete($database);
        File::deleteDirectory($directory);
    }
})->skip(fn (): bool => new ExecutableFinder()->find('sqlite3') === null, 'needs the sqlite3 CLI');
