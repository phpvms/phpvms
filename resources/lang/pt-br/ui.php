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
    'brand_tagline' => 'Operações de frota',
    'nav_flights'   => 'Voos',
    'nav_bids'      => 'Reservas',
    'nav_tours'     => 'Tours',
    'nav_logbook'   => 'Logbook',
    'on_duty'       => 'Em serviço',
    'role_pilot'    => 'Piloto',

    // Top bar
    'search'             => 'Buscar',
    'search_placeholder' => 'Buscar voos, aeroportos, PIREPs…',
    'toggle_theme'       => 'Alterar tema',
    'notifications'      => 'Notificações',

    // Sidebar account menu
    'go_to_admin' => 'Admin',
    'sign_in'     => 'Entrar',
    'sign_out'    => 'Sair',
    'theme'       => 'Tema',
    'theme_light' => 'Claro',
    'theme_dark'  => 'Escuro',
    'theme_auto'  => 'Auto',

    // Dashboard chrome
    'customize'          => 'Personalizar',
    'done'               => 'Concluir',
    'add_widget'         => 'Adicionar widget',
    'reset'              => 'Redefinir',
    'all_widgets_placed' => 'Todos os widgets posicionados',
    'on_leave'           => 'Em licença',

    // Activity feed widget
    'activity'         => 'Atividade',
    'loading_activity' => 'Carregando atividades…',
    'activity_error'   => 'Não foi possível carregar o feed de atividades.',
    'no_activity'      => 'Nenhuma atividade ainda',

    // Latest news widget
    'latest_news' => 'Últimas notícias',
    'no_news'     => 'Nenhuma notícia ainda',

    // Next flight widget
    'next_flight'           => 'Próximo voo',
    'ready_to_fly'          => 'Pronto para voar',
    'last_flight_title'     => 'Último voo',
    'find_a_flight'         => 'Encontrar um voo',
    'start_flight_planning' => 'Iniciar o planejamento de voo',
    'ofp_ready'             => 'OFP pronto',
    'ofp_not_planned'       => 'Não planejado',
];
