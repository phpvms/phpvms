<?php

declare(strict_types=1);

return [
    401 => [
        'title'   => '不適切なアクセス',
        'message' => 'この操作を行う権限はありません。 <a href=":link">ここ</a> をクリックしてホームに戻る。',
    ],
    404 => [
        'title'     => 'ページが存在しません',
        'message'   => 'このページは存在していないみたいです。<a href=":link">ここ</a> をクリックしてホームに戻る。',
        'not_exist' => 'お探しのページは存在しません。',
    ],
    500 => [
        'title'   => 'サーバーエラー',
        'message' => 'こちら側で問題が発生しました。パイロットの方は、ここに至るまでの操作をサイト管理者にお知らせください。',
    ],
    503 => [
        'title'   => 'サーバーエラー',
        'message' => 'エラーが発生しました',
    ],
    'addon_process' => [
        'timeout' => '更新が :seconds 秒以内に完了しませんでした。',
        'killed'  => 'サーバーがPHPプロセスを停止しました(シグナル :signal)。サーバーのメモリが不足している可能性があります。',
        'stopped' => 'PHPプロセスがコード :code で終了しました。',
    ],
    'database_unreachable' => [
        'title'   => '一時的に利用できません',
        'message' => '現在このサイトは停止しています。しばらくしてからもう一度お試しください。',
    ],
    'not_installed' => [
        'title'   => '未セットアップ',
        'message' => 'phpVMSはまだセットアップされていません。このサイトの運営者の方は、インストーラーを開いてセットアップを完了してください。',
        'link'    => 'インストーラーを開く',
    ],
    'not_authorized'         => '申し訳ありませんが、この機能にアクセスまたは実行する権限がありません。',
    'go_home'                => 'ホームへ',
    'go_back'                => '戻る',
    'page_missing'           => '申し訳ありませんが、お探しのページは存在しません。',
    'inform_webmaster'       => '一般ユーザーの方は、このエラーと発生までの手順をサイト管理者にお知らせください。',
    'for_administrators'     => '管理者の方へ:',
    'check_logs'             => 'エラーの詳細はLaravelのログを確認してください',
    'enable_debug'           => '環境ファイルで :setting を有効にして、このページを開き直してください',
    'disable_debug'          => ':setting を有効にした場合は、セキュリティのため、作業後に必ず無効に戻してください。',
    'once_more_information'  => '詳しい情報が得られたら:',
    'ask_for_help'           => '必要な情報をすべて添えてサポートを依頼する',
    'resolve_yourself'       => '可能であれば、ご自身で問題の解決を試みる',
    'screenshot_notice'      => 'このページのスクリーンショットを共有しても役に立ちません。詳しい情報を添えてください。',
    'docs_link'              => 'phpVMSドキュメント | ヘルプを受ける',
    'maintenance_page_title' => 'サーバーメンテナンス',
    'maintenance_title'      => 'まもなく再開します',
    'maintenance_message'    => '現在サーバーのメンテナンス中です。まもなく再開します。しばらくお待ちください。',
    'page_forbidden'         => 'このページにアクセスする権限がありません。',
    'action_unavailable'     => 'この操作は現在利用できません。',
];
