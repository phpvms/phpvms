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
    'brand_tagline' => 'Ops. de flota',
    'nav_flights'   => 'Vuelos',
    'nav_bids'      => 'Reservas',
    'nav_tours'     => 'Tours',
    'nav_logbook'   => 'Libro de vuelo',
    'on_duty'       => 'De servicio',
    'role_pilot'    => 'Piloto',

    // Top bar
    'search'             => 'Buscar',
    'search_placeholder' => 'Buscar vuelos, aeropuertos, PIREPs…',
    'toggle_theme'       => 'Cambiar tema',
    'notifications'      => 'Notificaciones',

    // Sidebar account menu
    'go_to_admin' => 'Admin',
    'sign_in'     => 'Iniciar sesión',
    'sign_out'    => 'Cerrar sesión',
    'theme'       => 'Tema',
    'theme_light' => 'Claro',
    'theme_dark'  => 'Oscuro',
    'theme_auto'  => 'Automático',

    // Dashboard chrome
    'customize'          => 'Personalizar',
    'done'               => 'Listo',
    'add_widget'         => 'Añadir widget',
    'reset'              => 'Restablecer',
    'all_widgets_placed' => 'Todos los widgets están colocados',
    'on_leave'           => 'En excedencia',

    // Activity feed widget
    'activity'         => 'Actividad',
    'loading_activity' => 'Cargando actividad…',
    'activity_error'   => 'No se ha podido cargar el muro de actividad.',
    'no_activity'      => 'Todavía no hay actividad',

    // Latest news widget
    'latest_news' => 'Últimas noticias',
    'no_news'     => 'Todavía no hay noticias',

    // Next flight widget
    'next_flight'           => 'Próximo vuelo',
    'ready_to_fly'          => 'Listo para volar',
    'last_flight_title'     => 'Último vuelo',
    'find_a_flight'         => 'Buscar un vuelo',
    'start_flight_planning' => 'Empezar la planificación del vuelo',
    'ofp_ready'             => 'OFP listo',
    'ofp_not_planned'       => 'Sin planificar',
];
