<?php

use App\Features\Assets\AssetService;
use App\Jobs\GenerateBrandingSizes;
use App\Models\Asset;
use App\Support\Branding;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

/**
 * Data migration: a logo uploaded before mail showed one has no PNG copy yet.
 */
return new class() extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('assets')) {
            return;
        }

        $logo = app(AssetService::class)->find(Asset::SLOT_BRANDING, Branding::KEY_LOGO);

        // A link logo has no file to read, and the job clears the other sizes before it finds that out.
        if ($logo !== null && !$logo->isLink()) {
            GenerateBrandingSizes::dispatch($logo->id);
        }
    }
};
