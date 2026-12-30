<?php

declare(strict_types=1);

return [
    // Admin OAuth client resource
    'client'                  => 'OAuthクライアント',
    'clients'                 => 'OAuthクライアント',
    'client_name'             => '名前',
    'client_type'             => 'クライアントの種類',
    'client_type_hint'        => '認可コードはシークレットを持つサードパーティアプリ向け、PKCEはシークレットを持たない公開アプリ(モバイル/SPA)向け、クライアントクレデンシャルはマシン間アクセス向けです。',
    'type_authorization_code' => '認可コード(コンフィデンシャル)',
    'type_pkce'               => '認可コード + PKCE(パブリック)',
    'type_client_credentials' => 'クライアントクレデンシャル(マシン間)',
    'redirect_uris'           => 'リダイレクトURI',
    'redirect_uris_hint'      => '認可後にユーザーが戻る先です。URIごとにEnterを押して追加します。',
    'grant_types'             => 'グラントタイプ',
    'confidential'            => 'コンフィデンシャル',
    'public_pkce'             => 'パブリック(PKCE)',
    'revoked'                 => '取り消し済み',
    'revoked_hint'            => '取り消されたクライアントは、トークンの取得にも使用にも利用できなくなります。',
    'rotate_secret'           => 'シークレットを再発行',
    'rotate_secret_confirm'   => '新しいシークレットを生成し、現在のシークレットを直ちに無効にします。古いシークレットを使うアプリケーションは、更新するまで動作しなくなります。',
    'secret_created_title'    => 'クライアントシークレット — 今すぐコピーしてください',
    'secret_rotated_title'    => '新しいクライアントシークレット — 今すぐコピーしてください',
    'secret_created_body'     => 'クライアントID: :id — シークレット: :secret。このシークレットはハッシュ化して保存されるため、二度と表示されません。',

    // User Connections UI
    'connections'                 => '連携',
    'connections_intro'           => 'あなたの代わりにAPIにアクセスできるアプリケーションとトークンを管理します。',
    'authorized_apps'             => '認可済みアプリケーション',
    'authorize_request'           => ':client があなたのアカウントへのアクセス許可を求めています。',
    'no_authorized_apps'          => '認可したアプリケーションはありません。',
    'revoke'                      => '取り消す',
    'confirm_revoke_token'        => 'このトークンを取り消しますか?',
    'confirm_revoke_connection'   => 'このアプリケーションを取り消しますか?',
    'scopes'                      => 'スコープ',
    'personal_access_tokens'      => '個人用アクセストークン',
    'personal_access_tokens_hint' => '自作スクリプトやACARSクライアントからAPIを利用するためのトークンを作成します。必要なスコープだけを選んでください。',
    'create_token'                => 'トークンを作成',
    'token_name'                  => 'トークン名',
    'no_tokens'                   => '個人用アクセストークンはまだ作成していません。',
    'token_created_title'         => '新しい個人用アクセストークン',
    'token_created_body'          => '今すぐコピーしてください。二度と表示されません。',
    'created'                     => '作成日',
    'expires'                     => '有効期限',
    'select_scopes'               => 'スコープを選択',

    // Device code sign-in
    'device_title'          => 'アプリにサインイン',
    'device_intro'          => 'アプリに表示されているコードを入力してください。',
    'device_code_invalid'   => 'コードが間違っているか、有効期限が切れています。アプリでサインインをやり直してください。',
    'device_compare'        => 'このコードが :client に表示されているコードと同じか確認してください。ご自身でサインインを開始した場合にのみ確認してください。',
    'device_approved_title' => 'アクセスを許可しました',
    'device_denied_title'   => 'アクセスを拒否しました',
    'device_return'         => 'アプリに戻ってください。',

    // Legacy api key section
    'legacy_key_deprecated' => 'APIキーは、スコープ付きの個人用アクセストークンに置き換えられます。上で個人用アクセストークンを作成することを推奨します。',
    'scope'                 => [
        'all'            => 'API全体へのフルアクセス',
        'airlines_read'  => 'エアラインの閲覧',
        'airports_read'  => '空港の閲覧',
        'assets_read'    => '非公開アセット(サウンド、ペイントキットなど)の閲覧',
        'fleet_read'     => '機材と機体の閲覧',
        'flights_read'   => 'フライト、スケジュール、ブリーフィングの閲覧',
        'pireps_read'    => 'あなたのPIREPと詳細の閲覧',
        'pireps_write'   => 'PIREPの提出・更新とACARSデータの送信',
        'user_read'      => 'あなたのプロフィール、機材、PIREPの閲覧',
        'bids_write'     => 'フライト予約の作成と削除',
        'settings_write' => 'アカウント設定の更新',
    ],
];
