<?php

declare(strict_types=1);

return [
    // Tabs and list controls
    'browse_registry' => 'レジストリを参照',
    'updates'         => '更新',
    'installed_tab'   => 'インストール済み',
    'browse_tab'      => '探す',
    'registry_tab'    => 'レジストリ',
    'all_categories'  => 'すべてのカテゴリー',
    'search_addons'   => '名前または発行元で:count件のアドオンを検索…',
    'no_addons_found' => 'アドオンが見つかりません。',
    'select_an_addon' => '詳細を表示するアドオンを選んでください。',

    // Card grid, filters and peek
    'search_placeholder'     => '名前、発行元、IDで検索…',
    'category'               => 'カテゴリー',
    'official_only'          => '公式のみ',
    'badge_update'           => '更新',
    'untested'               => '未検証',
    'no_installable_version' => 'レジストリにインストール可能なバージョンがありません。',
    'search_addons_short'    => 'アドオンを検索',
    'any'                    => '指定なし',
    'sort_name'              => '名前順(A–Z)',
    'details'                => '詳細',
    'repository_link'        => 'リポジトリ',
    'compatibility'          => '互換性',
    'compat_ok'              => 'この環境は要件を満たしています。',
    'publisher'              => '発行元',
    'license'                => 'ライセンス',
    'source'                 => 'ソース',

    // Enable-state tabs within the active tab
    'state_all'      => 'すべて',
    'state_enabled'  => '有効',
    'state_disabled' => '無効',

    // Page header
    'heading'               => 'アドオン',
    'metric_listed'         => '掲載',
    'metric_updates'        => '更新あり',
    'metric_disabled'       => '無効',
    'check_updates'         => '更新を確認',
    'no_results_title'      => '絞り込み条件に一致するものはありません',
    'no_results_hint'       => '検索をクリアするか、別のカテゴリーを選ぶと、ほかのカタログが表示されます。',
    'nothing_selected'      => 'アドオンを選択',
    'nothing_selected_hint' => '一覧から選ぶと、要件、変更内容、入手元を確認できます。',

    // Detail register
    'official'         => '公式',
    'official_hint'    => '公式アドオン',
    'website'          => 'ウェブサイト',
    'changelog'        => '変更履歴',
    'changelog_inline' => 'パネルで開きます',
    'compatible'       => '互換性あり',
    'version'          => 'バージョン',
    'released'         => 'リリース日',
    // Register labels. The lowercase `installed`/`latest`/`requires` keys
    // above are inline words in sentences; these are column headings.
    'label_installed' => 'インストール済み',
    'label_latest'    => '最新',
    'label_requires'  => '要件',
    'label_size'      => 'サイズ',
    'enable'          => '有効化',
    'disable'         => '無効化',
    'remove'          => '削除',
    'verify_note'     => 'ダウンロードしたファイルは、ディスクに書き込む前に、発行元のSHA-256と :host の署名で検証されます。',
    'showing_range'   => ':total件中 :from–:to件を表示',
    'previous'        => '前へ',
    'next'            => '次へ',

    // Sync status
    'not_synced'     => 'レジストリは未同期です',
    'synced_when'    => 'レジストリの同期: :when',
    'showing_cached' => 'キャッシュを表示中',
    'refresh'        => '再読み込み',

    // Row and detail facts
    'by'               => '作者',
    'by_publisher'     => '作者: :publisher',
    'installs'         => 'インストール数',
    'update_available' => '更新あり',
    'installed'        => 'インストール済み',
    'disabled'         => '無効',
    'bundled'          => 'phpVMSに同梱',
    'bundled_short'    => '同梱',
    'requires'         => '要件',
    'latest'           => '最新',
    'channel'          => 'チャンネル',
    'releases'         => 'リリース',
    'repository'       => 'リポジトリ',
    'verified_note'    => 'sha256検証済み · :host が署名',

    // Actions, modal, notifications
    'install'                => 'インストール',
    'update_to'              => 'v:version に更新',
    'install_name'           => ':name をインストール',
    'upload_zip'             => '.zipをアップロード',
    'addon_package'          => 'アドオンパッケージ',
    'run_migrations'         => 'インストール後にデータベースマイグレーションを実行',
    'requires_ok'            => '要件 :req ✓',
    'size'                   => 'サイズ :size',
    'verified_download'      => 'ダウンロードはレジストリの署名とsha256で検証されます。',
    'addon_installed'        => 'アドオンをインストールしました',
    'install_failed'         => 'インストールに失敗しました',
    'enable_failed'          => '有効化に失敗しました',
    'disable_failed'         => '無効化に失敗しました',
    'install_queued'         => 'インストールをキューに追加しました',
    'install_running_bg'     => 'インストールはバックグラウンドで実行中です。',
    'queued'                 => '待機中…',
    'catalog_refreshed'      => 'カタログを更新しました',
    'registry_unreachable'   => 'レジストリに接続できませんでした',
    'showing_cached_catalog' => '最後にキャッシュしたカタログを表示しています。',

    'addon_deleted'              => 'アドオンを削除しました',
    'addon_disabled_not_removed' => 'アドオンは削除されず、無効化されました',
    'addon_ships_with_phpvms'    => 'このアドオンはphpVMSに同梱されているため、ここではファイルを削除できません。無効化されて一覧に残り、データは変更されていません。このアドオンを含まないバージョンのphpVMSをデプロイすると削除されます。',

    // Install links (?install=author/package)
    'link_invalid'                  => 'そのインストールリンクは無効です',
    'link_invalid_body'             => 'アドオンは author/package の形式で指定します。',
    'link_no_permission'            => 'アドオンをインストールできません',
    'link_no_permission_body'       => 'アドオンの編集権限を持つ管理者に依頼してください。',
    'link_not_found'                => 'アドオンが見つかりません',
    'link_not_found_body'           => 'レジストリのカタログに :id はありません。',
    'link_version_unavailable'      => 'インストールできるのは現在のバージョンのみです',
    'link_version_unavailable_body' => 'レジストリが提供しているのは :name v:version で、リンクのバージョンではありません。',

    // Install job: progress steps, notifications and failures
    'requesting_download'    => 'レジストリにダウンロードをリクエストしています…',
    'installing'             => 'インストール中…',
    'updating'               => '更新中…',
    'running_migrations'     => 'マイグレーションを実行中…',
    'installed_done'         => 'インストールしました。',
    'addon_ready'            => ':name の準備ができました。',
    'addon_install_failed'   => 'アドオンのインストールに失敗しました',
    'migration_failed'       => 'マイグレーションに失敗しました: :error',
    'registry_incomplete'    => 'レジストリの応答が不完全です。',
    'registry_other_addon'   => 'レジストリが別のアドオンについて応答しました。',
    'registry_other_version' => 'レジストリが別のバージョンについて応答しました。',
    'registry_expired'       => 'レジストリの応答が期限切れです。',
    'release_unavailable'    => 'このリリースは利用できなくなりました(取り下げられた可能性があります)。',
    'release_not_ready'      => 'このリリースはまだダウンロードの準備ができていません。しばらくしてからもう一度お試しください。',
    'mint_failed'            => 'レジストリがダウンロードを発行できませんでした(HTTP :status)。',

    // Compatibility
    'requires_list'   => '要件 :requirements',
    'requires_php'    => 'php :required 以上が必要です(現在は :current)',
    'requires_phpvms' => 'phpvms :required 以上が必要です(現在は :current)',
];
