<?php

declare(strict_types=1);

return [
    'discord' => [
        /*
         * Broadcast announcements address a Discord channel rather than a
         * request, so these resolve against the application locale.
         */
        'fields' => [
            'dep_airport'  => '出発空港',
            'arr_airport'  => '到着空港',
            'equipment'    => '機材',
            'flight_time'  => '飛行時間',
            'distance'     => '距離',
            'landing_rate' => '着陸率',
            'legs'         => 'レグ数',
        ],

        'pirep_filed'        => 'フライト :ident が提出されました',
        'pirep_filed_status' => 'フライト :ident :verb',
        'pirep_diverted'     => 'フライト :ident がダイバートしました',

        'diverted' => [
            'pilot_in_command'   => '機長: :pilot',
            'flight_no'          => '便名',
            'orig'               => '出発地',
            'dest'               => '目的地',
            'equipment'          => '機材',
            'diverted'           => 'ダイバート先',
            'reason'             => '理由',
            'not_reported'       => '未報告',
            'reason_crashed'     => ':airport 付近で墜落',
            'reason_operational' => '運航上の理由',
        ],
        'flight_by'             => ':mention さんのフライト',
        'award_received'        => '賞 :award を受賞しました',
        'awarded_to'            => ':mention さんに授与',
        'rank_changed'          => 'ランクが変わりました :rank',
        'rank_changed_for'      => ':mention さんのランクが変わりました',
        'news'                  => 'ニュース: :subject',
        'read_more'             => '続きを読む',
        'user_registered'       => '新規ユーザーが登録しました: :ident',
        'tour_completed'        => 'ツアー :tour を完了しました',
        'tour_completed_by'     => ':mention さんが飛行',
        'monthly_finances'      => '財務レポート: :month',
        'monthly_finances_line' => '**:airline** (:currency): 収入 :credits、支出 :debits、収支 **:net**',

        /*
         * Verbs completing "Flight <ident> ...", keyed by PirepPhase value.
         */
        'status' => [
            'INI' => 'は準備を開始しました',
            'SCH' => 'は予定されています',
            'BST' => 'は搭乗中です',
            'RDT' => 'は出発準備が完了しました',
            'PBT' => 'はプッシュバック中です',
            'OFB' => 'は出発しました',
            'DIR' => 'は除氷の準備が完了しました',
            'DIC' => 'は除氷中です',
            'GRT' => 'は地上で引き返しています',
            'TXI' => 'はタキシング中です',
            'TOF' => 'は離陸しました',
            'ICL' => 'は初期上昇中です',
            'TKO' => 'は巡航中です',
            'ENR' => 'は巡航中です',
            'DV'  => 'はダイバートしました',
            'TEN' => 'はアプローチ中です',
            'APR' => 'はアプローチ中です',
            'FIN' => 'はファイナルアプローチ中です',
            'LDG' => 'は着陸中です',
            'LAN' => 'は着陸しました',
            'ONB' => 'は到着しました',
            'ARR' => 'は到着しました',
            'DX'  => 'はキャンセルされました',
            'PSD' => 'は一時停止中です',
            'EMG' => 'は緊急降下中です',
        ],
    ],
    'mail' => [
        'thanks'         => 'よろしくお願いします。',
        'pirep_accepted' => [
            'title'   => 'PIREPが承認されました',
            'body'    => 'あなたのPIREPが承認されました',
            'subject' => 'PIREPが承認されました',
        ],
        'pirep_rejected' => [
            'title'   => 'PIREPが拒否されました',
            'body'    => 'あなたのPIREPが拒否されました',
            'subject' => 'PIREPが拒否されました',
        ],
        'invite' => [
            'title'   => ':app への参加に招待されました',
            'body'    => '下のリンクから、このメールアドレスでアカウントを登録できます。',
            'button'  => '今すぐ登録',
            'subject' => ':app への参加に招待されました',
        ],
        'management'        => ':app 運営チーム',
        'new_login_details' => [
            'intro'          => ':app の新しいログイン情報は次のとおりです:',
            'do_not_share'   => 'この情報は他の人と共有しないでください。',
            'email'          => 'メールアドレス:',
            'password'       => '仮パスワード:',
            'ready'          => 'アカウントが利用できるようになりました。',
            'reset_password' => '初回ログイン時にパスワードを再設定してください。',
            'button'         => 'ログインしてパスワードを再設定',
        ],
        'thanks_for_signing_up' => 'ご登録ありがとうございます、:name さん。',
        'user_pending'          => [
            'body'    => 'アカウントが承認され次第、お知らせします。',
            'subject' => '登録は承認待ちです',
        ],
        'user_registered' => [
            'body'    => 'アカウントが利用できるようになりました。',
            'button'  => '今すぐアカウントにアクセス',
            'subject' => ':app へようこそ',
        ],
        'user_rejected' => [
            'title'   => ':name さん、こんにちは。',
            'body'    => '当エアラインへの登録は承認されませんでした。ご不明な点は管理者にお問い合わせください。',
            'subject' => '登録は承認されませんでした',
        ],
        'pilot_id_range' => [
            'title'    => 'パイロットIDの使用状況',
            'capacity' => '設定されたパイロットIDの範囲(:start-:end)の使用率は :percent% です。',
            'in_use'   => 'パイロットID :total件中 :taken件が使用中です。',
            'subject'  => 'パイロットIDの使用率が :percent% です',
        ],
        'pirep_submitted' => [
            'title'   => '新しいPIREPが提出されました',
            'body'    => ':pilot さんが新しいPIREPを提出しました',
            'subject' => '新しいPIREPが提出されました',
        ],
        'admin_user_registered' => [
            'title'   => '新しいユーザーが登録しました',
            'name'    => '名前: :name',
            'email'   => 'メールアドレス: :email',
            'state'   => '状態: :state',
            'subject' => '新しいユーザーが登録しました',
        ],
        'admin_user_leave' => [
            'title'            => 'パイロットが休暇中になりました',
            'pilot'            => 'パイロット: :pilot',
            'last_pirep'       => '最後のPIREP: :date',
            'no_pirep'         => 'PIREPはまだありません',
            'last_login'       => '最終ログイン: :date',
            'never_signed_in'  => 'ログインしたことがありません',
            'view_pilot'       => 'パイロットを表示',
            'subject'          => 'パイロットが休暇中に設定されました',
            'returned_title'   => 'パイロットが休暇から復帰しました',
            'returned_subject' => 'パイロットが休暇から復帰しました',
        ],
    ],
    'email_failure' => [
        'title'          => 'メールの送信に失敗しました',
        'body'           => 'メールの送信に失敗しました: :error',
        'body_recipient' => ':recipient へのメール送信に失敗しました: :error',
    ],
    'journal_currency' => [
        'updated'      => '仕訳帳の通貨を更新しました',
        'updated_body' => '仕訳帳と取引は :currency になりました。',
        'failed'       => '仕訳帳の通貨の更新に失敗しました',
    ],
    'addons' => [
        'v7_skipped'      => 'phpVMS 7 のモジュールはスキップされました',
        'v7_skipped_body' => '次のモジュールは8.x対応版が必要なため、読み込まれていません: :modules。ファイルとデータは保持されます。',
        'disabled'        => 'アドオン ":name" を無効化しました',
        'disabled_body'   => ':source が失敗しました: :error アドオンを修正してから、もう一度有効にしてください。',
    ],
    'pilot_id_range' => [
        'title' => 'パイロットIDの使用率が :percent% です',
        'body'  => 'パイロットID :total件中 :taken件が使用中です(範囲 :start-:end)。',
    ],
];
