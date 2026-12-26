<?php

declare(strict_types=1);

return [
    'errors' => [
        'already_installed'    => 'アドオンはすでにインストールされています: :name',
        'not_installed'        => 'アドオンがインストールされていません: :name',
        'older_version'        => 'バージョン :version は、インストール済みの :installed より古いバージョンです。',
        'update_active_theme'  => 'この更新では、有効なテーマ ":theme" の名前が変更されるか、削除されます。先に別のテーマを選択してください。',
        'active_theme_disable' => 'テーマ ":theme" は有効なテーマのため、無効化できません。先に別のテーマを選択してください。',
        'active_theme_delete'  => 'テーマ ":theme" は有効なテーマのため、削除できません。先に別のテーマを選択してください。',
        'other_addon'          => 'パッケージに含まれているのは ":expected" ではなく ":actual" アドオンです。',
        'invalid_name'         => '無効なアドオン名です: :name',
        'invalid_theme_name'   => '無効なテーマ名です: ":name"。英字、数字、"-"、"_" を使用してください。',
        'theme_exists'         => 'テーマ ":name" はすでに存在します。',
        'bundled_delete'       => 'アドオン ":name" は phpVMS に同梱されているため、削除できません。',
        'bundled_disable'      => 'アドオン ":name" は phpVMS に同梱されているため、無効化できません。',
        'update_failed'        => '更新に失敗しました: :error',
    ],
];
