<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * News items become addressable pages: a unique slug for the URL, a `public`
 * switch and a `published_at` timestamp.
 *
 * Existing rows are backfilled here so every row has a slug before the unique
 * index goes on. They become published (published_at = created_at) but stay
 * private (public = false): handing the staff's existing internal news to the
 * public site is not a data migration's call. Duplicate subjects get -2, -3
 * suffixes in id order.
 */
return new class() extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('news')) {
            return;
        }

        $addedSlug = false;

        Schema::table('news', function (Blueprint $table) use (&$addedSlug): void {
            if (!Schema::hasColumn('news', 'slug')) {
                $table->string('slug')->nullable()->after('subject');
                $addedSlug = true;
            }

            if (!Schema::hasColumn('news', 'public')) {
                $table->boolean('public')->default(false)->after('body');
            }

            if (!Schema::hasColumn('news', 'published_at')) {
                $table->timestamp('published_at')->nullable()->after('public');
            }
        });

        $this->backfillExistingNews();

        if ($addedSlug) {
            Schema::table('news', function (Blueprint $table): void {
                $table->string('slug')->nullable(false)->change();
            });
        }

        if (!Schema::hasIndex('news', 'news_slug_unique')) {
            Schema::table('news', function (Blueprint $table): void {
                $table->unique('slug');
            });
        }
    }

    public function down(): void
    {
        if (!Schema::hasTable('news')) {
            return;
        }

        if (Schema::hasIndex('news', 'news_slug_unique')) {
            Schema::table('news', function (Blueprint $table): void {
                $table->dropUnique(['slug']);
            });
        }

        Schema::table('news', function (Blueprint $table): void {
            foreach (['slug', 'public', 'published_at'] as $column) {
                if (Schema::hasColumn('news', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }

    /**
     * Give every row that has no slug yet a unique one from its subject, and
     * treat it as published (private) at its creation time.
     */
    private function backfillExistingNews(): void
    {
        $taken = DB::table('news')->whereNotNull('slug')->pluck('slug')->all();
        $taken = array_flip(array_map(static fn (mixed $slug): string => (string) $slug, $taken));

        $rows = DB::table('news')
            ->whereNull('slug')
            ->orderBy('id')
            ->get(['id', 'subject', 'created_at']);

        foreach ($rows as $row) {
            $base = Str::slug((string) $row->subject);

            if ($base === '') {
                $base = 'news-'.$row->id;
            }

            $slug = $base;
            $suffix = 2;

            while (isset($taken[$slug])) {
                $slug = $base.'-'.$suffix;
                $suffix++;
            }

            $taken[$slug] = true;

            DB::table('news')->where('id', $row->id)->update([
                'slug'         => $slug,
                'published_at' => $row->created_at,
            ]);
        }
    }
};
