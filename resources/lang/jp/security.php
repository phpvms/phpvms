<?php

declare(strict_types=1);

/*
 * Two-factor authentication and passkeys: the sign-in pages and the profile's Security section.
 */
return [
    'title'             => 'セキュリティ',
    'description'       => '二要素認証とパスキー',
    'confirm_to_manage' => '二要素認証やパスキーを変更するには、パスワードを確認してください。',
    'manage'            => '管理',

    'two_factor' => [
        'title'               => '二要素認証',
        'description'         => 'パスワードでサインインするたびに、認証アプリのコードを求めます。',
        'on'                  => 'オン',
        'off'                 => 'オフ',
        'enable'              => 'オンにする',
        'disable'             => 'オフにする',
        'setup'               => '認証アプリでこのQRコードを読み取るか、セットアップキーを入力してから、表示される6桁のコードを入力してください。',
        'setup_key'           => 'セットアップキー',
        'code'                => '認証コード',
        'confirm'             => '確認',
        'cancel'              => 'キャンセル',
        'recovery_codes'      => 'リカバリーコード',
        'recovery_codes_help' => 'これらのコードは安全な場所に保管してください。認証アプリを失った場合、各コードで一度だけサインインできます。',
        'regenerate'          => '新しいリカバリーコード',
        'unavailable'         => 'このサイトでは二要素認証を利用できません。',
    ],

    'passkeys' => [
        'title'            => 'パスキー',
        'description'      => 'パスワードの代わりに、指紋、顔、または端末のPINでサインインします。',
        'sign_in'          => 'パスキーでサインイン',
        'name'             => 'パスキー名',
        'name_placeholder' => '例: MacBook、iPhone',
        'add'              => 'パスキーを追加',
        'remove'           => '削除',
        'none'             => 'パスキーはまだありません。',
        'added_on'         => ':date に追加',
        'last_used'        => '最終使用 :date',
        'failed'           => 'パスキーを使用できませんでした。もう一度お試しください。',
        'unsupported'      => 'このブラウザはパスキーに対応していません。',
    ],

    'challenge' => [
        'title'             => '二要素認証',
        'code_help'         => '認証アプリの6桁のコードを入力してください。',
        'recovery_help'     => 'リカバリーコードのいずれかを入力してください。',
        'recovery_code'     => 'リカバリーコード',
        'use_recovery_code' => 'リカバリーコードを使う',
        'use_code'          => '認証コードを使う',
        'submit'            => 'サインイン',
    ],

    'confirm_password' => [
        'title'        => 'パスワードの確認',
        'description'  => '保護されたエリアです。続行するにはパスワードを確認してください。',
        'submit'       => '確認',
        'with_passkey' => 'パスキーで確認',
    ],

    // Keyed by the `status` Fortify and Passkeys flash after a form post.
    'status' => [
        'two-factor-authentication-enabled'   => '以下で二要素認証の設定を完了してください。',
        'two-factor-authentication-confirmed' => '二要素認証がオンになりました。リカバリーコードを保存してください。',
        'two-factor-authentication-disabled'  => '二要素認証はオフです。',
        'recovery-codes-generated'            => '新しいリカバリーコードを作成しました。古いコードは使用できません。',
        'passkey-added'                       => 'パスキーを追加しました。',
        'passkey-deleted'                     => 'パスキーを削除しました。',
    ],
];
