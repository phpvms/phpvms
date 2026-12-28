<?php

declare(strict_types=1);

return [
    'errors' => [
        'already_installed'    => 'Addon already installed: :name',
        'not_installed'        => 'Addon not installed: :name',
        'older_version'        => 'Version :version is older than the installed :installed.',
        'update_active_theme'  => 'This update renames or removes the active theme ":theme". Select another theme first.',
        'active_theme_disable' => 'The ":theme" theme is the active theme and cannot be disabled. Select another theme first.',
        'active_theme_delete'  => 'The ":theme" theme is the active theme and cannot be deleted. Select another theme first.',
        'other_addon'          => 'The package holds the ":actual" addon, not ":expected".',
        'invalid_name'         => 'Invalid addon name: :name',
        'invalid_theme_name'   => 'Invalid theme name: ":name". Use letters, digits, "-" and "_".',
        'theme_exists'         => 'A theme named ":name" already exists.',
        'bundled_delete'       => 'The ":name" addon is bundled with phpVMS and cannot be deleted.',
        'bundled_disable'      => 'The ":name" addon is bundled with phpVMS and cannot be disabled.',
        'update_failed'        => 'Update failed: :error',
    ],
];
