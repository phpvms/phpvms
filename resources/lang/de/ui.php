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
    'nav_flights'   => 'Flüge',
    'nav_bids'      => 'Buchungen',
    'nav_tours'     => 'Touren',
    'nav_logbook'   => 'Logbuch',
    'on_duty'       => 'Im Dienst',
    'role_pilot'    => 'Pilot',

    // Top bar
    'search'             => 'Suchen',
    'search_placeholder' => 'Flüge, Flughäfen, PIREPs suchen…',
    'toggle_theme'       => 'Design wechseln',
    'notifications'      => 'Benachrichtigungen',

    // Sidebar account menu
    'go_to_admin' => 'Admin',
    'sign_in'     => 'Anmelden',
    'sign_out'    => 'Abmelden',
    'theme'       => 'Design',
    'theme_light' => 'Hell',
    'theme_dark'  => 'Dunkel',
    'theme_auto'  => 'Auto',

    // Dashboard chrome
    'customize'          => 'Anpassen',
    'done'               => 'Fertig',
    'add_widget'         => 'Widget hinzufügen',
    'reset'              => 'Zurücksetzen',
    'all_widgets_placed' => 'Alle Widgets platziert',
    'on_leave'           => 'Im Urlaub',

    // Activity feed widget
    'activity'         => 'Aktivität',
    'loading_activity' => 'Aktivität wird geladen…',
    'activity_error'   => 'Der Aktivitätsfeed konnte nicht geladen werden.',
    'no_activity'      => 'Noch keine Aktivität',

    // Latest news widget
    'latest_news' => 'Neueste News',
    'no_news'     => 'Noch keine News',

    // Next flight widget
    'next_flight'           => 'Nächster Flug',
    'ready_to_fly'          => 'Startklar',
    'last_flight_title'     => 'Letzter Flug',
    'find_a_flight'         => 'Flug finden',
    'start_flight_planning' => 'Flugplanung starten',
    'ofp_ready'             => 'OFP bereit',
    'ofp_not_planned'       => 'Nicht geplant',
];
