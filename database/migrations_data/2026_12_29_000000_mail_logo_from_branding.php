<?php

use App\Features\Assets\AssetService;
use App\Features\Email\Actions\MakeMailLogo;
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

        if ($logo !== null) {
            app(MakeMailLogo::class)->handle($logo);
        }
    }
};
