<?php

declare(strict_types=1);

/*
 * SPA UI copy — strings the Vue frontend renders that don't already exist in a
 * shared group. Theme-agnostic group name (`ui`), not tied to any one theme.
 * Consumed by laravel-vue-i18n via the Inertia-shared message map (see
 * HandleInertiaRequests::spaMessages). Reuse existing groups (common, flights,
 * ...) where a key already exists; add SPA-specific copy here.
 */

return [
    // Nav rail
    'brand_tagline' => 'Opérations flotte',
    'nav_flights'   => 'Vols',
    'nav_bids'      => 'Réservations',
    'nav_tours'     => 'Tours',
    'nav_logbook'   => 'Carnet de vol',
    'on_duty'       => 'En service',
    'role_pilot'    => 'Pilote',

    // Top bar
    'search'             => 'Rechercher',
    'search_placeholder' => 'Rechercher des vols, aéroports, PIREPs…',
    'toggle_theme'       => 'Changer de thème',
    'notifications'      => 'Notifications',

    // Sidebar account menu
    'go_to_admin' => 'Administration',
    'sign_in'     => 'Se connecter',
    'sign_out'    => 'Se déconnecter',
    'theme'       => 'Thème',
    'theme_light' => 'Clair',
    'theme_dark'  => 'Sombre',
    'theme_auto'  => 'Auto',

    // Dashboard chrome
    'customize'          => 'Personnaliser',
    'done'               => 'Terminé',
    'add_widget'         => 'Ajouter un widget',
    'reset'              => 'Réinitialiser',
    'all_widgets_placed' => 'Tous les widgets sont placés',
    'on_leave'           => 'En congé',

    // Activity feed widget
    'activity'         => 'Activité',
    'loading_activity' => 'Chargement de l’activité…',
    'activity_error'   => 'Impossible de charger le fil d’activité.',
    'no_activity'      => 'Aucune activité pour le moment',

    // Latest news widget
    'latest_news' => 'Dernières actualités',
    'no_news'     => 'Aucune actualité pour le moment',

    // Next flight widget
    'next_flight'           => 'Prochain vol',
    'ready_to_fly'          => 'Prêt à voler',
    'last_flight_title'     => 'Dernier vol',
    'find_a_flight'         => 'Trouver un vol',
    'start_flight_planning' => 'Commencer la planification du vol',
    'ofp_ready'             => 'OFP prêt',
    'ofp_not_planned'       => 'Non planifié',
];
