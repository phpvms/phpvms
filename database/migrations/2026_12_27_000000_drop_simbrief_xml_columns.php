<?php

use App\Features\Setup\PostUpgrade\ConvertSimBriefOfps;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class() extends Migration
{
    public function up(): void
    {
        // For sites that ran 2025_07_26_170847 before it dropped the column.
        if (Schema::hasColumn('simbrief', 'acars_xml')) {
            Schema::dropColumns('simbrief', 'acars_xml');
        }

        // Kept while a 7.x OFP still waits for the simbrief_ofps task, which drops it then.
        ConvertSimBriefOfps::dropUnusedXml();
    }
};
