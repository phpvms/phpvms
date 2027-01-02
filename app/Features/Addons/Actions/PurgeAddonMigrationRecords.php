<?php

declare(strict_types=1);

namespace App\Features\Addons\Actions;

use App\Features\Addons\Support\AddonRoots;
use App\Models\Addon;
use Illuminate\Database\Migrations\Migrator;

/**
 * Deletes an addon's rows from the migrations table without running down(),
 * so a reinstall re-runs them against freshly dropped tables.
 */
final readonly class PurgeAddonMigrationRecords
{
    /**
     * @param string|null $addonPath where the files are, when moved from `$addon->getPath()`
     */
    public function handle(Addon $addon, ?string $addonPath = null): void
    {
        $names = $this->migrationNames($addon, $addonPath);

        if ($names === []) {
            return;
        }

        /** @var Migrator $migrator */
        $migrator = app('migrator');
        $migrator->setConnection(config('database.default'));

        $repository = $migrator->getRepository();

        foreach ($names as $name) {
            $repository->delete((object) ['migration' => $name]);
        }
    }

    /**
     * The names of the addon's migrations, as the migrations table stores them.
     *
     * @param  string|null  $addonPath where the files are, when moved from `$addon->getPath()`
     * @return list<string>
     */
    public function migrationNames(Addon $addon, ?string $addonPath = null): array
    {
        $path = AddonRoots::migrations($addonPath ?? $addon->getPath());

        if (!is_dir($path)) {
            return [];
        }

        /** @var Migrator $migrator */
        $migrator = app('migrator');

        return array_keys($migrator->getMigrationFiles([$path]));
    }
}
