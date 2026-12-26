<?php

declare(strict_types=1);

return [
    // Tabs and list controls
    'browse_registry' => 'Sfoglia il registry',
    'updates'         => 'Aggiornamenti',
    'installed_tab'   => 'Installati',
    'browse_tab'      => 'Sfoglia',
    'registry_tab'    => 'Registry',
    'all_categories'  => 'Tutte le categorie',
    'search_addons'   => 'Cerca tra :count add-on per nome o editore…',
    'no_addons_found' => 'Nessun add-on trovato.',
    'select_an_addon' => 'Seleziona un add-on per vederne i dettagli.',

    // Card grid, filters and peek
    'search_placeholder'     => 'Cerca per nome, editore o id…',
    'category'               => 'Categoria',
    'official_only'          => 'Solo ufficiali',
    'badge_update'           => 'Aggiornamento',
    'untested'               => 'Non testato',
    'no_installable_version' => 'Il registry non elenca versioni installabili.',
    'search_addons_short'    => 'Cerca add-on',
    'any'                    => 'Qualsiasi',
    'sort_name'              => 'Nome A–Z',
    'details'                => 'Dettagli',
    'repository_link'        => 'Repository',
    'compatibility'          => 'Compatibilità',
    'compat_ok'              => 'I requisiti sono soddisfatti su questa installazione.',
    'publisher'              => 'Editore',
    'license'                => 'Licenza',
    'source'                 => 'Sorgente',

    // Enable-state tabs within the active tab
    'state_all'      => 'Tutti',
    'state_enabled'  => 'Attivati',
    'state_disabled' => 'Disattivati',

    // Page header
    'heading'               => 'Add-on',
    'metric_listed'         => 'In elenco',
    'metric_updates'        => 'Aggiornamento disponibile|Aggiornamenti disponibili',
    'metric_disabled'       => 'Disattivati',
    'check_updates'         => 'Controlla aggiornamenti',
    'no_results_title'      => 'Nessun risultato per questi filtri',
    'no_results_hint'       => "Cancella la ricerca o scegli un'altra categoria per vedere il resto del catalogo.",
    'nothing_selected'      => 'Scegli un add-on',
    'nothing_selected_hint' => "Scegline uno dall'elenco per vedere cosa richiede, cosa è cambiato e da dove proviene.",

    // Detail register
    'official'         => 'Ufficiale',
    'official_hint'    => 'Add-on ufficiale',
    'website'          => 'Sito web',
    'changelog'        => 'Changelog',
    'changelog_inline' => 'si apre in un pannello',
    'compatible'       => 'Compatibile',
    'version'          => 'Versione',
    'released'         => 'Rilasciato',
    // Register labels. The lowercase `installed`/`latest`/`requires` keys
    // above are inline words in sentences; these are column headings.
    'label_installed' => 'Installata',
    'label_latest'    => 'Più recente',
    'label_requires'  => 'Richiede',
    'label_size'      => 'Dimensione',
    'enable'          => 'Attiva',
    'disable'         => 'Disattiva',
    'remove'          => 'Rimuovi',
    'verify_note'     => "I download vengono verificati con lo SHA-256 dell'editore e una firma di :host prima di scrivere qualsiasi cosa su disco.",
    'showing_range'   => 'Mostrati :from–:to di :total',
    'previous'        => 'Precedente',
    'next'            => 'Successivo',

    // Sync status
    'not_synced'     => 'Registry non ancora sincronizzato',
    'synced_when'    => 'Registry sincronizzato :when',
    'showing_cached' => 'dati in cache',
    'refresh'        => 'aggiorna',

    // Row and detail facts
    'by'               => 'di',
    'by_publisher'     => 'di :publisher',
    'installs'         => 'Installazioni',
    'update_available' => 'aggiornamento disponibile',
    'installed'        => 'installato',
    'disabled'         => 'disattivato',
    'bundled'          => 'incluso in phpVMS',
    'bundled_short'    => 'Incluso',
    'requires'         => 'richiede',
    'latest'           => 'più recente',
    'channel'          => 'canale',
    'releases'         => 'Versioni',
    'repository'       => 'repository',
    'verified_note'    => 'sha256 verificato · firmato da :host',

    // Actions, modal, notifications
    'install'                => 'Installa',
    'update_to'              => 'Aggiorna a v:version',
    'install_name'           => 'Installa :name',
    'upload_zip'             => 'Carica .zip',
    'addon_package'          => 'Pacchetto add-on',
    'run_migrations'         => "Esegui le migrazioni del database dopo l'installazione",
    'requires_ok'            => 'richiede :req ✓',
    'size'                   => 'dimensione :size',
    'verified_download'      => 'Il download viene verificato con la firma del registry e lo sha256.',
    'addon_installed'        => 'Add-on installato',
    'install_failed'         => 'Installazione non riuscita',
    'enable_failed'          => 'Attivazione non riuscita',
    'disable_failed'         => 'Disattivazione non riuscita',
    'install_queued'         => 'Installazione in coda',
    'install_running_bg'     => "L'installazione è in corso in background.",
    'queued'                 => 'In coda…',
    'catalog_refreshed'      => 'Catalogo aggiornato',
    'registry_unreachable'   => 'Impossibile raggiungere il registry',
    'showing_cached_catalog' => "Viene mostrato l'ultimo catalogo in cache.",

    'addon_deleted'              => 'Add-on rimosso',
    'addon_disabled_not_removed' => 'Add-on disattivato, non rimosso',
    'addon_ships_with_phpvms'    => 'Questo add-on è incluso in phpVMS, quindi i suoi file non possono essere rimossi qui. È stato disattivato e resta in elenco, e i suoi dati non sono stati toccati. Sparirà quando installerai una versione di phpVMS che non lo include più.',

    // Install links (?install=author/package)
    'link_invalid'                  => 'Il link di installazione non è valido',
    'link_invalid_body'             => 'Un add-on si indica come autore/pacchetto.',
    'link_no_permission'            => 'Non puoi installare add-on',
    'link_no_permission_body'       => 'Chiedi a un amministratore con il permesso di modificare gli add-on.',
    'link_not_found'                => 'Add-on non trovato',
    'link_not_found_body'           => 'Il catalogo del registry non elenca :id.',
    'link_version_unavailable'      => 'Si può installare solo la versione attuale',
    'link_version_unavailable_body' => 'Il registry offre :name v:version, non la versione indicata nel link.',

    // Install job: progress steps, notifications and failures
    'requesting_download'    => 'Richiesta del download al registry…',
    'installing'             => 'Installazione…',
    'updating'               => 'Aggiornamento…',
    'running_migrations'     => 'Esecuzione delle migrazioni…',
    'installed_done'         => 'Installato.',
    'addon_ready'            => ':name è pronto.',
    'addon_install_failed'   => "Installazione dell'addon non riuscita",
    'migration_failed'       => 'Migrazione non riuscita: :error',
    'registry_incomplete'    => 'La risposta del registry era incompleta.',
    'registry_other_addon'   => 'Il registry ha risposto per un addon diverso.',
    'registry_other_version' => 'Il registry ha risposto per una versione diversa.',
    'registry_expired'       => 'La risposta del registry è scaduta.',
    'release_unavailable'    => 'Questa versione non è più disponibile (potrebbe essere stata ritirata).',
    'release_not_ready'      => 'Questa versione non è ancora pronta per il download: riprova tra poco.',
    'mint_failed'            => 'Il registry non è riuscito a generare un download (HTTP :status).',

    // Compatibility
    'requires_list'   => 'richiede :requirements',
    'requires_php'    => 'php ≥ :required — stai usando :current',
    'requires_phpvms' => 'phpvms ≥ :required — stai usando :current',
];
