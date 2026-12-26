<?php

use App\Services\KvpService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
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
        }
    }
};
