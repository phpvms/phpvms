<?php

declare(strict_types=1);

namespace App\Console;

use Illuminate\Console\Attributes\Signature;
use Jlorente\DataMigrations\Console\Commands\MigrateDataCommand as BaseMigrateDataCommand;

/**
 * The package's `migrate-data`, with the `--schema-only` option declared.
 *
 * laravel/framework 13.48 made `MigrateCommand::runMigrations()` read
 * `--schema-only`. The package subclass replaces the parent `$signature` with
 * one that lacks it, so every run threw "The "schema-only" option does not
 * exist". Data migrations have no schema dump; the option only has to exist.
 *
 * Kept out of `app/Console/Commands` for the same autowiring reason as
 * DataMigrationInstallCommand; AppServiceProvider binds `command.migrate-data`.
 */
#[Signature('migrate-data {--database= : The database connection to use.}
                {--force : Force the operation to run when in production}
                {--path=* : The path(s) to the migrations files to be executed}
                {--realpath : Indicate any provided migration file paths are pre-resolved absolute paths}
                {--schema-only : Only load the schema dump without running any migrations}
                {--pretend : Dump the SQL queries that would be run}
                {--seed : Indicates if the seed task should be re-run}
                {--step : Force the migrations to be run so they can be rolled back individually}
                {--graceful : Return a successful exit code even if an error occurs}')]
class MigrateDataCommand extends BaseMigrateDataCommand {}
