<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Schema\ColumnDefinition;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    private const array OWNERS = ['flight_id', 'bundle_id', 'owner_group_id'];

    private const array TARGETS = ['subfleet_id', 'aircraft_id', 'group_id'];

    /**
     * One table for what flights, bundles and fleet groups accept, replacing
     * `flight_subfleet` and `bundle_subfleet`. A row pairs one owner with one
     * target, and a group cannot contain a group.
     *
     * Only PostgreSQL runs this in a transaction. Elsewhere a run can die half
     * way, so the old tables go last, `flight_subfleet` first: while it exists
     * the copy may be incomplete, and a retry starts over.
     */
    public function up(): void
    {
        if (Schema::hasTable('flight_subfleet')) {
            Schema::dropIfExists('fleet_assignments');
            Schema::dropIfExists('fleet_groups');

            $this->createTables();

            // In the database, not through models: soft-deleted subfleets keep
            // their rows, so restoring one still works. `flight_subfleet` had no
            // unique index, hence the distinct.
            foreach (['flight_subfleet' => 'flight_id', 'bundle_subfleet' => 'bundle_id'] as $table => $owner) {
                DB::table('fleet_assignments')->insertUsing(
                    [$owner, 'subfleet_id'],
                    DB::table($table)->select($owner, 'subfleet_id')->distinct()
                );
            }

            Schema::drop('flight_subfleet');
        }

        Schema::dropIfExists('bundle_subfleet');
    }

    /**
     * Groups and individual aircraft do not fit the old tables and are lost.
     */
    public function down(): void
    {
        if (Schema::hasTable('fleet_assignments')) {
            Schema::dropIfExists('flight_subfleet');
            Schema::dropIfExists('bundle_subfleet');

            $this->createOldTables();

            foreach (['flight_subfleet' => 'flight_id', 'bundle_subfleet' => 'bundle_id'] as $table => $owner) {
                DB::table($table)->insertUsing(
                    [$owner, 'subfleet_id'],
                    DB::table('fleet_assignments')
                        ->select($owner, 'subfleet_id')
                        ->whereNotNull($owner)
                        ->whereNotNull('subfleet_id')
                );
            }

            Schema::drop('fleet_assignments');
        }

        Schema::dropIfExists('fleet_groups');
    }

    private function createTables(): void
    {
        Schema::create('fleet_groups', function (Blueprint $table): void {
            $table->id();
            $table->string('name')->unique();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        // Column types must match their referents exactly or MySQL refuses the
        // foreign key: subfleets and aircraft use increments(), not id().
        Schema::create('fleet_assignments', function (Blueprint $table): void {
            $table->id();
            $this->flightId($table)->nullable();
            $table->unsignedBigInteger('bundle_id')->nullable();
            $table->unsignedBigInteger('owner_group_id')->nullable();
            $table->unsignedInteger('subfleet_id')->nullable();
            $table->unsignedInteger('aircraft_id')->nullable();
            $table->unsignedBigInteger('group_id')->nullable();

            // These also serve lookups by owner. NULLs never collide in a
            // unique index, so each one only covers its own kind of pair.
            foreach (self::OWNERS as $owner) {
                foreach (self::TARGETS as $target) {
                    if ($owner !== 'owner_group_id' || $target !== 'group_id') {
                        $table->unique([$owner, $target]);
                    }
                }
            }

            foreach (self::TARGETS as $target) {
                $table->index($target);
            }

            $table->foreign('flight_id')->references('id')->on('flights')->cascadeOnDelete();
            $table->foreign('bundle_id')->references('id')->on('flight_bundles')->cascadeOnDelete();
            $table->foreign('owner_group_id')->references('id')->on('fleet_groups')->cascadeOnDelete();
            $table->foreign('subfleet_id')->references('id')->on('subfleets')->cascadeOnDelete();
            $table->foreign('aircraft_id')->references('id')->on('aircraft')->cascadeOnDelete();
            $table->foreign('group_id')->references('id')->on('fleet_groups')->restrictOnDelete();
        });

        // SQLite can only declare a CHECK while creating the table, which
        // Laravel does not offer. FleetAssignment enforces the same rules.
        if (DB::getDriverName() !== 'sqlite') {
            $this->addCheck('one_owner', $this->exactlyOne(self::OWNERS));
            $this->addCheck('one_target', $this->exactlyOne(self::TARGETS));
            $this->addCheck('no_nested_group', 'owner_group_id is null or group_id is null');
        }
    }

    private function createOldTables(): void
    {
        Schema::create('flight_subfleet', function (Blueprint $table): void {
            $table->collation = 'utf8mb4_unicode_ci';
            $table->charset = 'utf8mb4';

            $table->bigIncrements('id');
            $table->unsignedInteger('subfleet_id');
            $this->flightId($table);

            $table->index(['flight_id', 'subfleet_id']);
            $table->index(['subfleet_id', 'flight_id']);

            $table->foreign('flight_id')->references('id')->on('flights')->cascadeOnDelete();
            $table->foreign('subfleet_id')->references('id')->on('subfleets')->cascadeOnDelete();
        });

        Schema::create('bundle_subfleet', function (Blueprint $table): void {
            $table->unsignedBigInteger('bundle_id');
            $table->unsignedInteger('subfleet_id');

            $table->foreign('bundle_id')->references('id')->on('flight_bundles')->cascadeOnDelete();
            $table->foreign('subfleet_id')->references('id')->on('subfleets')->cascadeOnDelete();

            $table->primary(['bundle_id', 'subfleet_id']);
            $table->index(['subfleet_id', 'bundle_id']);
        });
    }

    /**
     * MySQL refuses a foreign key between columns of different collations, and
     * an upgraded install's `flights.id` may not use the connection's default.
     * Naming the collation selects its character set too.
     */
    private function flightId(Blueprint $table): ColumnDefinition
    {
        $column = $table->string('flight_id', 36);

        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $column->collation(collect(Schema::getColumns('flights'))->firstWhere('name', 'id')['collation']);
        }

        return $column;
    }

    /**
     * @param list<string> $columns
     */
    private function exactlyOne(array $columns): string
    {
        // PostgreSQL cannot add booleans together, so spell the count out.
        return implode(' + ', array_map(
            fn (string $column): string => sprintf('case when %s is null then 0 else 1 end', $column),
            $columns
        )).' = 1';
    }

    private function addCheck(string $rule, string $expression): void
    {
        $grammar = DB::getQueryGrammar();

        DB::statement(sprintf(
            'alter table %s add constraint %s check (%s)',
            $grammar->wrapTable('fleet_assignments'),
            // MySQL wants these names unique across the whole database.
            $grammar->wrap(DB::getTablePrefix().'fleet_assignments_'.$rule.'_check'),
            $expression
        ));
    }
};
