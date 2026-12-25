<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        $this->removeDuplicateBids();

        Schema::table('bids', function (Blueprint $table): void {
            $table->unique(['user_id', 'flight_id'], 'bids_user_flight_unique');
        });
    }

    // v7 allowed double bids. The newest one of each pilot and flight stays.
    private function removeDuplicateBids(): void
    {
        $duplicates = DB::table('bids')
            ->select(['user_id', 'flight_id'])
            ->selectRaw('MAX(id) as keep_id')
            ->groupBy('user_id', 'flight_id')
            ->havingRaw('COUNT(*) > 1')
            ->get();

        foreach ($duplicates as $duplicate) {
            $removed = DB::table('bids')
                ->where(['user_id' => $duplicate->user_id, 'flight_id' => $duplicate->flight_id])
                ->where('id', '!=', $duplicate->keep_id)
                ->delete();

            Log::warning('Removed duplicate bids before adding unique index', [
                'user_id'   => $duplicate->user_id,
                'flight_id' => $duplicate->flight_id,
                'removed'   => $removed,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('bids', function (Blueprint $table): void {
            $table->dropUnique('bids_user_flight_unique');
        });
    }
};
