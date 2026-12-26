<?php

declare(strict_types=1);

return [
    // Tabs and list controls
    'browse_registry' => 'Registry durchsuchen',
    'updates'         => 'Updates',
    'installed_tab'   => 'Installiert',
    'browse_tab'      => 'Durchsuchen',
    'registry_tab'    => 'Registry',
    'all_categories'  => 'Alle Kategorien',
    'search_addons'   => ':count Add-ons nach Name oder Herausgeber durchsuchen…',
    'no_addons_found' => 'Keine Add-ons gefunden.',
    'select_an_addon' => 'Wähle ein Add-on, um seine Details zu sehen.',

    // Card grid, filters and peek
    'search_placeholder'     => 'Nach Name, Herausgeber oder ID suchen…',
    'category'               => 'Kategorie',
    'official_only'          => 'Nur offizielle',
    'badge_update'           => 'Update',
    'untested'               => 'Ungetestet',
    'no_installable_version' => 'Die Registry listet keine installierbare Version.',
    'search_addons_short'    => 'Add-ons suchen',
    'any'                    => 'Beliebig',
    'sort_name'              => 'Name A–Z',
    'details'                => 'Details',
    'repository_link'        => 'Repository',
    'compatibility'          => 'Kompatibilität',
    'compat_ok'              => 'Die Anforderungen sind bei dieser Installation erfüllt.',
    'publisher'              => 'Herausgeber',
    'license'                => 'Lizenz',
    'source'                 => 'Quelle',

    // Enable-state tabs within the active tab
    'state_all'      => 'Alle',
    'state_enabled'  => 'Aktiviert',
    'state_disabled' => 'Deaktiviert',

    // Page header
    'heading'               => 'Add-ons',
    'metric_listed'         => 'Gelistet',
    'metric_updates'        => 'Update verfügbar|Updates verfügbar',
    'metric_disabled'       => 'Deaktiviert',
    'check_updates'         => 'Nach Updates suchen',
    'no_results_title'      => 'Nichts passt zu diesen Filtern',
    'no_results_hint'       => 'Lösche die Suche oder wähle eine andere Kategorie, um den Rest des Katalogs zu sehen.',
    'nothing_selected'      => 'Wähle ein Add-on',
    'nothing_selected_hint' => 'Wähle eines aus der Liste, um zu sehen, was es benötigt, was sich geändert hat und woher es stammt.',

    // Detail register
    'official'         => 'Offiziell',
    'official_hint'    => 'Offizielles Add-on',
    'website'          => 'Website',
    'changelog'        => 'Änderungsprotokoll',
    'changelog_inline' => 'öffnet sich in einem Panel',
    'compatible'       => 'Kompatibel',
    'version'          => 'Version',
    'released'         => 'Veröffentlicht',
    // Register labels. The lowercase `installed`/`latest`/`requires` keys
    // above are inline words in sentences; these are column headings.
    'label_installed' => 'Installiert',
    'label_latest'    => 'Neueste',
    'label_requires'  => 'Benötigt',
    'label_size'      => 'Größe',
    'enable'          => 'Aktivieren',
    'disable'         => 'Deaktivieren',
    'remove'          => 'Entfernen',
    'verify_note'     => 'Downloads werden anhand der SHA-256-Summe des Herausgebers und einer Signatur von :host geprüft, bevor etwas auf die Festplatte geschrieben wird.',
    'showing_range'   => ':from–:to von :total',
    'previous'        => 'Zurück',
    'next'            => 'Weiter',

    // Sync status
    'not_synced'     => 'Registry noch nicht synchronisiert',
    'synced_when'    => 'Registry synchronisiert :when',
    'showing_cached' => 'Cache wird angezeigt',
    'refresh'        => 'aktualisieren',

    // Row and detail facts
    'by'               => 'von',
    'by_publisher'     => 'von :publisher',
    'installs'         => 'Installationen',
    'update_available' => 'Update verfügbar',
    'installed'        => 'installiert',
    'disabled'         => 'deaktiviert',
    'bundled'          => 'mit phpVMS ausgeliefert',
    'bundled_short'    => 'Mitgeliefert',
    'requires'         => 'benötigt',
    'latest'           => 'neueste',
    'channel'          => 'Kanal',
    'releases'         => 'Releases',
    'repository'       => 'Repository',
    'verified_note'    => 'sha256 geprüft · signiert von :host',

    // Actions, modal, notifications
    'install'                => 'Installieren',
    'update_to'              => 'Auf v:version aktualisieren',
    'install_name'           => ':name installieren',
    'upload_zip'             => '.zip hochladen',
    'addon_package'          => 'Add-on-Paket',
    'run_migrations'         => 'Nach der Installation Datenbankmigrationen ausführen',
    'requires_ok'            => 'benötigt :req ✓',
    'size'                   => 'Größe :size',
    'verified_download'      => 'Der Download wird anhand der Registry-Signatur und sha256 geprüft.',
    'addon_installed'        => 'Add-on installiert',
    'install_failed'         => 'Installation fehlgeschlagen',
    'enable_failed'          => 'Aktivieren fehlgeschlagen',
    'disable_failed'         => 'Deaktivieren fehlgeschlagen',
    'install_queued'         => 'Installation eingereiht',
    'install_running_bg'     => 'Die Installation läuft im Hintergrund.',
    'queued'                 => 'In der Warteschlange…',
    'catalog_refreshed'      => 'Katalog aktualisiert',
    'registry_unreachable'   => 'Registry nicht erreichbar',
    'showing_cached_catalog' => 'Der zuletzt zwischengespeicherte Katalog wird angezeigt.',

    'addon_deleted'              => 'Add-on entfernt',
    'addon_disabled_not_removed' => 'Add-on deaktiviert, nicht entfernt',
    'addon_ships_with_phpvms'    => 'Dieses Add-on wird mit phpVMS ausgeliefert, daher können seine Dateien hier nicht entfernt werden. Es wurde ausgeschaltet und bleibt aufgelistet, seine Daten blieben unberührt. Es verschwindet, wenn du eine phpVMS-Version installierst, die es nicht mehr enthält.',

    // Install links (?install=author/package)
    'link_invalid'                  => 'Dieser Installationslink ist ungültig',
    'link_invalid_body'             => 'Ein Add-on wird als author/package angegeben.',
    'link_no_permission'            => 'Du kannst keine Add-ons installieren',
    'link_no_permission_body'       => 'Wende dich an einen Administrator mit der Berechtigung, Add-ons zu bearbeiten.',
    'link_not_found'                => 'Add-on nicht gefunden',
    'link_not_found_body'           => 'Der Registry-Katalog listet :id nicht.',
    'link_version_unavailable'      => 'Nur die aktuelle Version kann installiert werden',
    'link_version_unavailable_body' => 'Die Registry bietet :name v:version an, nicht die Version aus dem Link.',

    // Install job: progress steps, notifications and failures
    'requesting_download'    => 'Download wird bei der Registry angefordert…',
    'installing'             => 'Wird installiert…',
    'updating'               => 'Wird aktualisiert…',
    'running_migrations'     => 'Migrationen werden ausgeführt…',
    'installed_done'         => 'Installiert.',
    'addon_ready'            => ':name ist bereit.',
    'addon_install_failed'   => 'Installation des Add-ons fehlgeschlagen',
    'migration_failed'       => 'Migration fehlgeschlagen: :error',
    'registry_incomplete'    => 'Die Antwort der Registry war unvollständig.',
    'registry_other_addon'   => 'Die Registry hat für ein anderes Add-on geantwortet.',
    'registry_other_version' => 'Die Registry hat für eine andere Version geantwortet.',
    'registry_expired'       => 'Die Antwort der Registry ist abgelaufen.',
    'release_unavailable'    => 'Dieses Release ist nicht mehr verfügbar (möglicherweise wurde es zurückgezogen).',
    'release_not_ready'      => 'Dieses Release steht noch nicht zum Download bereit – versuche es gleich erneut.',
    'mint_failed'            => 'Die Registry konnte keinen Download erzeugen (HTTP :status).',

    // Compatibility
    'requires_list'   => 'benötigt :requirements',
    'requires_php'    => 'php ≥ :required — du verwendest :current',
    'requires_phpvms' => 'phpvms ≥ :required — du verwendest :current',
];
