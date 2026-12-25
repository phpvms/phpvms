<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * A pilot holds an award once. Rows granted twice are removed first; the
 * earliest one keeps its date.
 */
return new class() extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('user_awards')
            ->select(['user_id', 'award_id'])
            ->selectRaw('MIN(id) as keep_id')
            ->groupBy('user_id', 'award_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            $removed = DB::table('user_awards')
                ->where(['user_id' => $duplicate->user_id, 'award_id' => $duplicate->award_id])
                ->where('id', '!=', $duplicate->keep_id)
                ->delete();

            Log::warning('Removed duplicate awards before adding unique index', [
                'user_id'  => $duplicate->user_id,
                'award_id' => $duplicate->award_id,
                'removed'  => $removed,
            ]);
        }

        if (!Schema::hasIndex('user_awards', 'user_awards_user_award_unique')) {
            Schema::table('user_awards', function (Blueprint $table): void {
                $table->unique(['user_id', 'award_id'], 'user_awards_user_award_unique');
            });
        }

        // The unique index covers the old one.
        if (Schema::hasIndex('user_awards', 'user_awards_user_id_award_id_index')) {
            Schema::table('user_awards', function (Blueprint $table): void {
                $table->dropIndex('user_awards_user_id_award_id_index');
            });
        }
    }

    public function down(): void
    {
        Schema::table('user_awards', function (Blueprint $table): void {
            $table->index(['user_id', 'award_id']);
            $table->dropUnique('user_awards_user_award_unique');
        });
    }
};
