<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Page sections: one row per section instance.
 *
 * Draft rows are the editor's working copy, published rows are what visitors
 * see, and revision rows (pointing at their page_revisions row) are the
 * snapshots taken at publish time. A page with no rows at a stage keeps using
 * its HTML body. Foreign keys are declared at CREATE TABLE time so SQLite gets
 * them too; pages.id and page_revisions.id are bigIncrements, so the FK columns
 * match their parent key exactly. Charset and collation are pinned to match
 * page_revisions so a site's DB_CHARSET cannot change them (the engine keeps
 * the connection default); options is long text (HTML sections can exceed
 * TEXT's 64 KB on MySQL) holding one section's JSON-encoded values.
 */
return new class() extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('page_sections')) {
            return;
        }

        Schema::create('page_sections', function (Blueprint $table): void {
            $table->charset = 'utf8mb4';
            $table->collation = 'utf8mb4_unicode_ci';

            $table->uuid('id')->primary();
            $table->unsignedBigInteger('page_id');
            $table->unsignedBigInteger('page_revision_id')->nullable();
            $table->string('stage');
            $table->string('type');
            $table->boolean('enabled')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->longText('options');
            $table->timestamps();

            $table->foreign('page_id')->references('id')->on('pages')->cascadeOnDelete();
            $table->foreign('page_revision_id')->references('id')->on('page_revisions')->cascadeOnDelete();

            $table->index(['page_id', 'stage', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_sections');
    }
};
