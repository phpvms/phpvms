<?php

declare(strict_types=1);

namespace App\Features\Setup\Actions;

use App\Support\InstallMarker;
use Illuminate\Support\Facades\DB;
use Symfony\Component\Filesystem\Path;

/**
 * Creates the empty SQLite database file of a new install.
 */
final readonly class CreateSqliteFile
{
    public function __construct(private InstallMarker $marker) {}

    public function handle(): void
    {
        $connection = DB::connection();
        $database = $connection->getDatabaseName();

        // An installed site with a missing file has lost its data: an empty one would hide that.
        if ($connection->getDriverName() !== 'sqlite' || $database === ':memory:' || $this->marker->exists()) {
            return;
        }

        // A relative path is read from the app root, never from the web root.
        $path = Path::makeAbsolute($database, base_path());

        if (!file_exists($path)) {
            // Silenced: when it fails, the first query reports the missing file.
            @touch($path);
        }
    }
}
