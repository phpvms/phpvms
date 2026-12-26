<?php

declare(strict_types=1);

return [
    // Tabs and list controls
    'browse_registry' => 'Parcourir le registre',
    'updates'         => 'Mises à jour',
    'installed_tab'   => 'Installées',
    'browse_tab'      => 'Parcourir',
    'registry_tab'    => 'Registre',
    'all_categories'  => 'Toutes les catégories',
    'search_addons'   => 'Rechercher parmi :count extensions par nom ou éditeur…',
    'no_addons_found' => 'Aucune extension trouvée.',
    'select_an_addon' => 'Sélectionnez une extension pour voir ses détails.',

    // Card grid, filters and peek
    'search_placeholder'     => 'Rechercher par nom, éditeur ou identifiant…',
    'category'               => 'Catégorie',
    'official_only'          => 'Officielles uniquement',
    'badge_update'           => 'Mise à jour',
    'untested'               => 'Non testée',
    'no_installable_version' => 'Le registre ne propose aucune version installable.',
    'search_addons_short'    => 'Rechercher des extensions',
    'any'                    => 'Toutes',
    'sort_name'              => 'Nom A–Z',
    'details'                => 'Détails',
    'repository_link'        => 'Dépôt',
    'compatibility'          => 'Compatibilité',
    'compat_ok'              => 'Les prérequis sont satisfaits sur cette installation.',
    'publisher'              => 'Éditeur',
    'license'                => 'Licence',
    'source'                 => 'Source',

    // Enable-state tabs within the active tab
    'state_all'      => 'Toutes',
    'state_enabled'  => 'Activées',
    'state_disabled' => 'Désactivées',

    // Page header
    'heading'               => 'Extensions',
    'metric_listed'         => 'Répertoriées',
    'metric_updates'        => 'Mise à jour disponible|Mises à jour disponibles',
    'metric_disabled'       => 'Désactivées',
    'check_updates'         => 'Rechercher des mises à jour',
    'no_results_title'      => 'Rien ne correspond à ces filtres',
    'no_results_hint'       => 'Effacez la recherche ou choisissez une autre catégorie pour voir le reste du catalogue.',
    'nothing_selected'      => 'Choisissez une extension',
    'nothing_selected_hint' => 'Choisissez-en une dans la liste pour voir ses prérequis, ce qu’elle a modifié et d’où elle vient.',

    // Detail register
    'official'         => 'Officielle',
    'official_hint'    => 'Extension officielle',
    'website'          => 'Site web',
    'changelog'        => 'Journal des modifications',
    'changelog_inline' => 's’ouvre dans un panneau',
    'compatible'       => 'Compatible',
    'version'          => 'Version',
    'released'         => 'Publiée',
    // Register labels. The lowercase `installed`/`latest`/`requires` keys
    // above are inline words in sentences; these are column headings.
    'label_installed' => 'Installée',
    'label_latest'    => 'Dernière',
    'label_requires'  => 'Prérequis',
    'label_size'      => 'Taille',
    'enable'          => 'Activer',
    'disable'         => 'Désactiver',
    'remove'          => 'Supprimer',
    'verify_note'     => 'Les téléchargements sont vérifiés avec le SHA-256 de l’éditeur et une signature de :host avant toute écriture sur le disque.',
    'showing_range'   => 'Affichage de :from à :to sur :total',
    'previous'        => 'Précédent',
    'next'            => 'Suivant',

    // Sync status
    'not_synced'     => 'Registre pas encore synchronisé',
    'synced_when'    => 'Registre synchronisé :when',
    'showing_cached' => 'version en cache affichée',
    'refresh'        => 'actualiser',

    // Row and detail facts
    'by'               => 'par',
    'by_publisher'     => 'par :publisher',
    'installs'         => 'Installations',
    'update_available' => 'mise à jour disponible',
    'installed'        => 'installée',
    'disabled'         => 'désactivée',
    'bundled'          => 'fournie avec phpVMS',
    'bundled_short'    => 'Fournie',
    'requires'         => 'nécessite',
    'latest'           => 'dernière',
    'channel'          => 'canal',
    'releases'         => 'Versions',
    'repository'       => 'dépôt',
    'verified_note'    => 'sha256 vérifié · signé par :host',

    // Actions, modal, notifications
    'install'                => 'Installer',
    'update_to'              => 'Mettre à jour vers la v:version',
    'install_name'           => 'Installer :name',
    'upload_zip'             => 'Envoyer un .zip',
    'addon_package'          => 'Paquet d’extension',
    'run_migrations'         => 'Exécuter les migrations de base de données après l’installation',
    'requires_ok'            => 'nécessite :req ✓',
    'size'                   => 'taille :size',
    'verified_download'      => 'Le téléchargement est vérifié par la signature du registre et le sha256.',
    'addon_installed'        => 'Extension installée',
    'install_failed'         => 'Échec de l’installation',
    'enable_failed'          => 'Échec de l’activation',
    'disable_failed'         => 'Échec de la désactivation',
    'install_queued'         => 'Installation mise en file d’attente',
    'install_running_bg'     => 'L’installation s’exécute en arrière-plan.',
    'queued'                 => 'En file d’attente…',
    'catalog_refreshed'      => 'Catalogue actualisé',
    'registry_unreachable'   => 'Impossible d’accéder au registre',
    'showing_cached_catalog' => 'Affichage du dernier catalogue mis en cache.',

    'addon_deleted'              => 'Extension supprimée',
    'addon_disabled_not_removed' => 'Extension désactivée, non supprimée',
    'addon_ships_with_phpvms'    => 'Cette extension est fournie avec phpVMS, ses fichiers ne peuvent donc pas être supprimés ici. Elle a été désactivée, reste répertoriée et ses données n’ont pas été touchées. Elle disparaîtra lorsque vous déploierez une version de phpVMS qui ne l’inclut plus.',

    // Install links (?install=author/package)
    'link_invalid'                  => 'Ce lien d’installation n’est pas valide',
    'link_invalid_body'             => 'Une extension est désignée sous la forme author/package.',
    'link_no_permission'            => 'Vous ne pouvez pas installer d’extensions',
    'link_no_permission_body'       => 'Adressez-vous à un administrateur autorisé à modifier les extensions.',
    'link_not_found'                => 'Extension introuvable',
    'link_not_found_body'           => 'Le catalogue du registre ne répertorie pas :id.',
    'link_version_unavailable'      => 'Seule la version actuelle peut être installée',
    'link_version_unavailable_body' => 'Le registre propose :name v:version, et non la version indiquée dans le lien.',

    // Install job: progress steps, notifications and failures
    'requesting_download'    => 'Demande de téléchargement auprès du registre…',
    'installing'             => 'Installation…',
    'updating'               => 'Mise à jour…',
    'running_migrations'     => 'Exécution des migrations…',
    'installed_done'         => 'Installée.',
    'addon_ready'            => ':name est prête.',
    'addon_install_failed'   => 'Échec de l’installation de l’extension',
    'migration_failed'       => 'Échec de la migration : :error',
    'registry_incomplete'    => 'La réponse du registre était incomplète.',
    'registry_other_addon'   => 'Le registre a répondu pour une autre extension.',
    'registry_other_version' => 'Le registre a répondu pour une autre version.',
    'registry_expired'       => 'La réponse du registre a expiré.',
    'release_unavailable'    => 'Cette version n’est plus disponible (elle a peut-être été retirée).',
    'release_not_ready'      => 'Cette version n’est pas encore prête à être téléchargée : réessayez dans un instant.',
    'mint_failed'            => 'Le registre n’a pas pu générer de téléchargement (HTTP :status).',

    // Compatibility
    'requires_list'   => 'nécessite :requirements',
    'requires_php'    => 'php ≥ :required — vous utilisez :current',
    'requires_phpvms' => 'phpvms ≥ :required — vous utilisez :current',
];
