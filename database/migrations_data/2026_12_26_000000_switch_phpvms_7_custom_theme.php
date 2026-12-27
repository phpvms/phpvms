<?php

use App\Services\KvpService;
use App\Settings\GeneralSettings;
use App\Support\AdminNotice;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Log;

/**
 * Data migration: a custom phpvms 7 theme calls routes and views that are gone,
 * so its pilot pages fail. The site moves to Airside and the theme stays installed.
 */
return new class() extends Migration
{
    // The themes 7.x and 8.x ship; a site on one of these is left alone.
    private const array BUNDLED = ['airside', 'seven', 'beta', 'default'];

    public function up(): void
    {
        if (!app(KvpService::class)->get('upgraded_from_7')) {
            return;
        }

        $settings = app(GeneralSettings::class);
        $theme = $settings->theme;

        if ($theme === '' || in_array($theme, self::BUNDLED, true)) {
            return;
        }

        Log::warning("The theme '{$theme}' was made for phpvms 7; the site now uses Airside.");
        AdminNotice::send(
            'The site now uses the Airside theme',
            "Your theme '{$theme}' was made for phpvms 7 and can break pages. It is still installed: update it, then turn it on again under Theme.",
        );

        // Last: if the notice fails, the next run finds the old theme and tries both again.
        $settings->theme = 'airside';
        $settings->save();
    }
};
