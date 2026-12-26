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
    'brand_tagline' => '運航管理',
    'nav_flights'   => 'フライト',
    'nav_bids'      => '予約',
    'nav_tours'     => 'ツアー',
    'nav_logbook'   => 'ログブック',
    'on_duty'       => '勤務中',
    'role_pilot'    => 'パイロット',

    // Top bar
    'search'             => '検索',
    'search_placeholder' => 'フライト、空港、PIREPを検索…',
    'toggle_theme'       => 'テーマ切替',
    'notifications'      => '通知',

    // Sidebar account menu
    'go_to_admin' => '管理画面',
    'sign_in'     => 'サインイン',
    'sign_out'    => 'サインアウト',
    'theme'       => 'テーマ',
    'theme_light' => 'ライト',
    'theme_dark'  => 'ダーク',
    'theme_auto'  => '自動',

    // Dashboard chrome
    'customize'          => 'カスタマイズ',
    'done'               => '完了',
    'add_widget'         => 'ウィジェットを追加',
    'reset'              => 'リセット',
    'all_widgets_placed' => 'すべてのウィジェットを配置済み',
    'on_leave'           => '休暇中',

    // Activity feed widget
    'activity'         => 'アクティビティ',
    'loading_activity' => 'アクティビティを読み込み中…',
    'activity_error'   => 'アクティビティフィードを読み込めませんでした。',
    'no_activity'      => 'アクティビティはまだありません',

    // Latest news widget
    'latest_news' => '最新ニュース',
    'no_news'     => 'ニュースはまだありません',

    // Next flight widget
    'next_flight'           => '次のフライト',
    'ready_to_fly'          => '出発準備',
    'last_flight_title'     => '前回のフライト',
    'find_a_flight'         => 'フライトを探す',
    'start_flight_planning' => 'フライトプランニングを開始',
    'ofp_ready'             => 'OFP準備完了',
    'ofp_not_planned'       => '未計画',
];
