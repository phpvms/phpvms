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
    'brand_tagline' => 'Filo Operasyonları',
    'nav_flights'   => 'Uçuşlar',
    'nav_bids'      => 'Rezervasyonlar',
    'nav_tours'     => 'Turlar',
    'nav_logbook'   => 'Uçuş Defteri',
    'on_duty'       => 'Görevde',
    'role_pilot'    => 'Pilot',

    // Top bar
    'search'             => 'Ara',
    'search_placeholder' => 'Uçuş, havalimanı, PIREP ara…',
    'toggle_theme'       => 'Temayı değiştir',
    'notifications'      => 'Bildirimler',

    // Sidebar account menu
    'go_to_admin' => 'Yönetim',
    'sign_in'     => 'Giriş yap',
    'sign_out'    => 'Çıkış yap',
    'theme'       => 'Tema',
    'theme_light' => 'Açık',
    'theme_dark'  => 'Koyu',
    'theme_auto'  => 'Otomatik',

    // Dashboard chrome
    'customize'          => 'Özelleştir',
    'done'               => 'Bitti',
    'add_widget'         => 'Bileşen ekle',
    'reset'              => 'Sıfırla',
    'all_widgets_placed' => 'Tüm bileşenler yerleştirildi',
    'on_leave'           => 'İzinde',

    // Activity feed widget
    'activity'         => 'Etkinlik',
    'loading_activity' => 'Etkinlik yükleniyor…',
    'activity_error'   => 'Etkinlik akışı yüklenemedi.',
    'no_activity'      => 'Henüz etkinlik yok',

    // Latest news widget
    'latest_news' => 'Son haberler',
    'no_news'     => 'Henüz haber yok',

    // Next flight widget
    'next_flight'           => 'Sonraki uçuş',
    'ready_to_fly'          => 'Uçmaya hazır',
    'last_flight_title'     => 'Son uçuş',
    'find_a_flight'         => 'Uçuş bul',
    'start_flight_planning' => 'Uçuş planlamaya başla',
    'ofp_ready'             => 'OFP hazır',
    'ofp_not_planned'       => 'Planlanmadı',
];
