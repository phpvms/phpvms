<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Pilot comments on PIREPs and their reports. Separate from `pirep_comments`,
 * which stays the staff remarks thread. Tables keep the connection's charset;
 * only `pirep_id` copies `pireps.id`'s, so the FK holds on v7 sites.
 */
return new class() extends Migration
{
    public function up(): void
    {
        Schema::create('pirep_user_comments', function (Blueprint $table): void {
            $table->id();
            $pirepId = $table->string('pirep_id', 36);

            if (($parent = $this->parentCollation('pireps', 'id')) !== null) {
                $pirepId->charset($parent[0])->collation($parent[1]);
            }

            $table->unsignedInteger('user_id');
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->text('body');
            $table->timestamp('hidden_at')->nullable();
            $table->unsignedInteger('hidden_by')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['pirep_id', 'parent_id', 'created_at']);

            $table->foreign('pirep_id')->references('id')->on('pireps')->cascadeOnDelete();
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('parent_id')->references('id')->on('pirep_user_comments')->cascadeOnDelete();
            $table->foreign('hidden_by')->references('id')->on('users')->nullOnDelete();
        });

        Schema::create('pirep_user_comment_reports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('comment_id')->constrained('pirep_user_comments')->cascadeOnDelete();
            $table->unsignedInteger('user_id');
            $table->string('reason', 500)->nullable();
            $table->timestamp('resolved_at')->nullable()->index();
            $table->unsignedInteger('resolved_by')->nullable();
            $table->timestamps();

            $table->unique(['comment_id', 'user_id']);

            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('resolved_by')->references('id')->on('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pirep_user_comment_reports');
        Schema::dropIfExists('pirep_user_comments');
    }

    /**
     * The parent key's charset and collation: v7 sites never pinned one, and
     * MySQL rejects an FK across mismatched collations. Null off MySQL/MariaDB.
     *
     * @return array{string, string}|null
     */
    private function parentCollation(string $table, string $column): ?array
    {
        $connection = Schema::getConnection();

        if (!in_array($connection->getDriverName(), ['mysql', 'mariadb'], true)) {
            return null;
        }

        $row = $connection->selectOne(
            'select CHARACTER_SET_NAME as charset, COLLATION_NAME as collation
            from information_schema.COLUMNS
            where TABLE_SCHEMA = ? and TABLE_NAME = ? and COLUMN_NAME = ?',
            [$connection->getDatabaseName(), $connection->getTablePrefix().$table, $column]
        );

        return $row?->collation !== null ? [$row->charset, $row->collation] : null;
    }
};
