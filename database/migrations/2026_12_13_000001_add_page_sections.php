<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Page sections: an ordered document of section instances alongside the body.
 *
 * `pages.draft_sections` is the working copy, `pages.sections` is what visitors
 * see, and `page_revisions.sections` is the snapshot taken at publish time. All
 * three are nullable on purpose: null means "this stage still uses the body".
 * The body-only pages and revisions that already exist keep working untouched
 * and are never rewritten by this migration.
 */
return new class() extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pages')) {
            Schema::table('pages', function (Blueprint $table): void {
                if (!Schema::hasColumn('pages', 'draft_sections')) {
                    $table->json('draft_sections')->nullable()->after('draft_body');
                }

                if (!Schema::hasColumn('pages', 'sections')) {
                    $table->json('sections')->nullable()->after('body');
                }
            });
        }

        if (Schema::hasTable('page_revisions')) {
            Schema::table('page_revisions', function (Blueprint $table): void {
                if (!Schema::hasColumn('page_revisions', 'sections')) {
                    $table->json('sections')->nullable()->after('body');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('pages')) {
            Schema::table('pages', function (Blueprint $table): void {
                if (Schema::hasColumn('pages', 'draft_sections')) {
                    $table->dropColumn('draft_sections');
                }

                if (Schema::hasColumn('pages', 'sections')) {
                    $table->dropColumn('sections');
                }
            });
        }

        if (Schema::hasTable('page_revisions')) {
            Schema::table('page_revisions', function (Blueprint $table): void {
                if (Schema::hasColumn('page_revisions', 'sections')) {
                    $table->dropColumn('sections');
                }
            });
        }
    }
};
