<?php

declare(strict_types=1);

return [
    // Tabs and list controls
    'browse_registry' => 'Browse registry',
    'updates'         => 'Updates',
    'installed_tab'   => 'Installed',
    'browse_tab'      => 'Browse',
    'registry_tab'    => 'Registry',
    'all_categories'  => 'All categories',
    'search_addons'   => 'Search :count add-ons by name or publisher…',
    'no_addons_found' => 'No addons found.',
    'select_an_addon' => 'Select an addon to see its details.',

    // Card grid, filters and peek
    'search_placeholder'     => 'Search by name, publisher or id…',
    'category'               => 'Category',
    'official_only'          => 'Official only',
    'badge_update'           => 'Update',
    'untested'               => 'Untested',
    'no_installable_version' => 'The registry lists no installable version.',
    'search_addons_short'    => 'Search add-ons',
    'any'                    => 'Any',
    'sort_name'              => 'Name A–Z',
    'details'                => 'Details',
    'repository_link'        => 'Repository',
    'compatibility'          => 'Compatibility',
    'compat_ok'              => 'Its requirements are met on this install.',
    'publisher'              => 'Publisher',
    'license'                => 'License',
    'source'                 => 'Source',

    // Enable-state tabs within the active tab
    'state_all'      => 'All',
    'state_enabled'  => 'Enabled',
    'state_disabled' => 'Disabled',

    // Page header
    'heading'               => 'Add-ons',
    'metric_listed'         => 'Listed',
    'metric_updates'        => 'Update available|Updates available',
    'metric_disabled'       => 'Disabled',
    'check_updates'         => 'Check for updates',
    'no_results_title'      => 'Nothing matches those filters',
    'no_results_hint'       => 'Clear the search or pick a different category to see the rest of the catalog.',
    'nothing_selected'      => 'Pick an add-on',
    'nothing_selected_hint' => 'Choose one from the list to see what it requires, what it changed and where it came from.',

    // Detail register
    'official'         => 'Official',
    'official_hint'    => 'Official add-on',
    'website'          => 'Website',
    'changelog'        => 'Changelog',
    'changelog_inline' => 'opens in a panel',
    'compatible'       => 'Compatible',
    'version'          => 'Version',
    'released'         => 'Released',
    // Register labels. The lowercase `installed`/`latest`/`requires` keys
    // above are inline words in sentences; these are column headings.
    'label_installed' => 'Installed',
    'label_latest'    => 'Latest',
    'label_requires'  => 'Requires',
    'label_size'      => 'Size',
    'enable'          => 'Enable',
    'disable'         => 'Disable',
    'remove'          => 'Remove',
    'verify_note'     => "Downloads are checked against the publisher's SHA-256 and a signature from :host before anything is written to disk.",
    'showing_range'   => 'Showing :from–:to of :total',
    'previous'        => 'Previous',
    'next'            => 'Next',

    // Sync status
    'not_synced'     => 'Registry not synced yet',
    'synced_when'    => 'Registry synced :when',
    'showing_cached' => 'showing cached',
    'refresh'        => 'refresh',

    // Row and detail facts
    'by'               => 'by',
    'by_publisher'     => 'by :publisher',
    'installs'         => 'Installs',
    'update_available' => 'update available',
    'installed'        => 'installed',
    'disabled'         => 'disabled',
    'bundled'          => 'bundled with phpVMS',
    'bundled_short'    => 'Bundled',
    'requires'         => 'requires',
    'latest'           => 'latest',
    'channel'          => 'channel',
    'releases'         => 'Releases',
    'repository'       => 'repository',
    'verified_note'    => 'sha256 verified · signed by :host',

    // Actions, modal, notifications
    'install'                => 'Install',
    'update_to'              => 'Update to v:version',
    'install_name'           => 'Install :name',
    'upload_zip'             => 'Upload .zip',
    'addon_package'          => 'Addon package',
    'run_migrations'         => 'Run database migrations after install',
    'requires_ok'            => 'requires :req ✓',
    'size'                   => 'size :size',
    'verified_download'      => 'The download is verified by registry signature and sha256.',
    'addon_installed'        => 'Addon installed',
    'install_failed'         => 'Install failed',
    'enable_failed'          => 'Enable failed',
    'disable_failed'         => 'Disable failed',
    'install_queued'         => 'Install queued',
    'install_running_bg'     => 'The install is running in the background.',
    'queued'                 => 'Queued…',
    'catalog_refreshed'      => 'Catalog refreshed',
    'registry_unreachable'   => 'Could not reach the registry',
    'showing_cached_catalog' => 'Showing the last cached catalog.',

    'addon_deleted'              => 'Add-on removed',
    'addon_disabled_not_removed' => 'Add-on disabled, not removed',
    'addon_ships_with_phpvms'    => 'This add-on ships with phpVMS, so its files cannot be removed here. It has been switched off and stays listed, and its data was left untouched. It will go when you deploy a version of phpVMS that no longer includes it.',

    // Install links (?install=author/package)
    'link_invalid'                  => 'That install link is not valid',
    'link_invalid_body'             => 'An add-on is named as author/package.',
    'link_no_permission'            => 'You cannot install add-ons',
    'link_no_permission_body'       => 'Ask an administrator with permission to edit add-ons.',
    'link_not_found'                => 'Add-on not found',
    'link_not_found_body'           => 'The registry catalog does not list :id.',
    'link_version_unavailable'      => 'Only the current version can be installed',
    'link_version_unavailable_body' => 'The registry offers :name v:version, not the version in the link.',

    // Install job: progress steps, notifications and failures
    'requesting_download'    => 'Requesting a download from the registry…',
    'installing'             => 'Installing…',
    'updating'               => 'Updating…',
    'running_migrations'     => 'Running migrations…',
    'installed_done'         => 'Installed.',
    'addon_ready'            => ':name is ready.',
    'addon_install_failed'   => 'Addon install failed',
    'migration_failed'       => 'Migration failed: :error',
    'registry_incomplete'    => 'The registry response was incomplete.',
    'registry_other_addon'   => 'The registry answered for a different addon.',
    'registry_other_version' => 'The registry answered for a different version.',
    'registry_expired'       => 'The registry answer has expired.',
    'release_unavailable'    => 'This release is no longer available (it may have been yanked).',
    'release_not_ready'      => 'This release is not ready to download yet — try again shortly.',
    'mint_failed'            => 'The registry could not mint a download (HTTP :status).',

    // Compatibility
    'requires_list'   => 'requires :requirements',
    'requires_php'    => 'php ≥ :required — you run :current',
    'requires_phpvms' => 'phpvms ≥ :required — you run :current',
];
