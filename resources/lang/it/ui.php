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
    'brand_tagline' => 'Fleet Ops',
    'nav_flights'   => 'Voli',
    'nav_bids'      => 'Prenotazioni',
    'nav_tours'     => 'Tour',
    'nav_logbook'   => 'Logbook',
    'on_duty'       => 'In servizio',
    'role_pilot'    => 'Pilota',

    // Top bar
    'search'             => 'Cerca',
    'search_placeholder' => 'Cerca voli, aeroporti, PIREP…',
    'toggle_theme'       => 'Cambia tema',
    'notifications'      => 'Notifiche',

    // Sidebar account menu
    'go_to_admin' => 'Admin',
    'sign_in'     => 'Accedi',
    'sign_out'    => 'Esci',
    'theme'       => 'Tema',
    'theme_light' => 'Chiaro',
    'theme_dark'  => 'Scuro',
    'theme_auto'  => 'Auto',

    // Dashboard chrome
    'customize'          => 'Personalizza',
    'done'               => 'Fatto',
    'add_widget'         => 'Aggiungi widget',
    'reset'              => 'Ripristina',
    'all_widgets_placed' => 'Tutti i widget sono posizionati',
    'on_leave'           => 'In congedo',

    // Activity feed widget
    'activity'         => 'Attività',
    'loading_activity' => 'Caricamento attività…',
    'activity_error'   => 'Impossibile caricare il feed attività.',
    'no_activity'      => 'Ancora nessuna attività',

    // Latest news widget
    'latest_news' => 'Ultime notizie',
    'no_news'     => 'Ancora nessuna notizia',

    // Next flight widget
    'next_flight'           => 'Prossimo volo',
    'ready_to_fly'          => 'Pronto a volare',
    'last_flight_title'     => 'Ultimo volo',
    'find_a_flight'         => 'Trova un volo',
    'start_flight_planning' => 'Inizia a pianificare il volo',
    'ofp_ready'             => 'OFP pronto',
    'ofp_not_planned'       => 'Non pianificato',
];
