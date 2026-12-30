<?php

declare(strict_types=1);

return [
    'namespace'            => 'Modules',
    'scan_for_new_on_boot' => true,

    // Maximum size (bytes) for a downloaded addon archive. 0 disables the cap.
    'max_download_bytes' => 100 * 1024 * 1024,

    // Limits on what an addon zip may unpack to. 0 disables a cap.
    'max_unpacked_bytes' => 500 * 1024 * 1024,
    'max_files'          => 20_000,

    // The registry's published addon manifest schema, kept as a local file and
    // re-downloaded once it is older than `ttl` seconds.
    'schema' => [
        'url'  => 'https://phpvms.net/schema/manifest.schema.v1.json',
        'path' => storage_path('app/addons/manifest.schema.json'),
        'ttl'  => 86400,
    ],

    // Addons that ship with phpvms. `phpvms:addons-link-bundled` copies each
    // modules/<name> into the addon root, and replaces the copy when its files
    // differ from the release, unless the copy is a newer version. Local and demo
    // link it instead. Discovery skips these names in modules/, so each loads
    // once, via its copy.
    'bundled' => [
        'phpvms-addon-manager',
        'phpvms-airside-theme',
        'phpvms-awards',
        'phpvms-widgets',
    ],

    'paths' => [
        // Where addons are installed: modules and themes, the bundled copies and
        // every addon installed at runtime. Discovery scans it first. Under storage/
        // because that is the persistent writable volume in compose.deploy.yml,
        // so installs survive a redeploy.
        'root' => storage_path('app/addons'),

        // Where the bundled addons' files live. Part of the release, never
        // written to at runtime. Discovery scans it after the root, skipping
        // the bundled names above.
        'bundled' => base_path('modules'),

        // Served through public/storage as /storage/ext/<addon>.
        'assets'  => storage_path('app/public/ext'),
        'staging' => storage_path('app/addon-staging'),
        // ADDONS_BOOT_CACHE moves it, as APP_CONFIG_CACHE moves the config
        // cache; a relative value is resolved against the app root. The test
        // suite uses this to boot from its own cache, not the install's.
        'boot_cache' => match (true) {
            (string) env('ADDONS_BOOT_CACHE', '') === ''            => storage_path('framework/phpvms-addons.json'),
            str_starts_with((string) env('ADDONS_BOOT_CACHE'), '/') => (string) env('ADDONS_BOOT_CACHE'),
            default                                                 => base_path((string) env('ADDONS_BOOT_CACHE')),
        },
    ],
];
