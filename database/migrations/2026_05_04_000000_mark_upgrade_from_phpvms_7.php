<?php

use App\Services\KvpService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

/**
 * Only a phpvms 7 site still has users and the `modules` table here: the next
 * migrations drop it. Later data migrations read this mark.
 */
return new class() extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('modules') && DB::table('users')->exists()) {
            app(KvpService::class)->save('upgraded_from_7', true);
            $this->emptyQueue();
        }
    }

    /**
     * Jobs phpvms 7 never ran would send months of old mail once cron takes them.
     * Here they go before the data migrations queue this version's own notices.
     */
    private function emptyQueue(): void
    {
        $connection = config('queue.connections.database.connection');
        $table = config('queue.connections.database.table');

        if (Schema::connection($connection)->hasTable($table)) {
            $jobs = DB::connection($connection)->table($table);
            $removed = $jobs->count();
            // TRUNCATE gives the disk space back but needs the DROP right
            rescue(fn () => $jobs->truncate(), fn () => $jobs->delete(), false);
            Log::info("Removed {$removed} queued jobs left by phpvms 7");
        }
    }
};
