<?php

declare(strict_types=1);

/*
 * Labels and descriptions of the core settings, by group and setting name.
 * See App\Support\Settings\SettingDefinition::label().
 */
return [
    'general' => [
        'site_name' => [
            'label'       => 'サイト名',
            'description' => '管理パネルとサイト全体に表示されるエアライン名です',
        ],
        'theme' => [
            'label'       => '現在のテーマ',
            'description' => '現在使用中のテーマです',
        ],
        'start_date' => [
            'label'       => '開始日',
            'description' => 'VAの開設日です',
        ],
        'admin_email' => [
            'label'       => '管理者メールアドレス',
            'description' => 'システム通知などの送信先メールアドレスです',
        ],
        'check_prerelease_version' => [
            'label'       => 'バージョン確認にプレリリース版を含める',
            'description' => '新しいバージョンを確認する際に、ベータ版などのプレリリース版を含めます',
        ],
        'telemetry' => [
            'label'       => 'phpvmsに利用情報を送信',
            'description' => 'インストール後、各アップデート後、および月に2回程度、phpvmsのバージョン、PHPのバージョン、データベースの種類とバージョンをランダムなIDとともに送信します。航空会社名、ウェブアドレス、メールアドレスは送信されません。',
        ],
        'google_analytics_id' => [
            'label'       => 'Google AnalyticsトラッキングID',
            'description' => 'Google AnalyticsのトラッキングIDを入力してください',
        ],
        'record_user_ip' => [
            'label'       => 'ユーザーのIPアドレスを記録',
            'description' => '登録時・ログイン時にユーザーのIPアドレスを記録します',
        ],
        'invite_only_registrations' => [
            'label'       => '招待制の新規登録',
            'description' => 'チェックすると、招待されたユーザーのみが登録できます',
        ],
        'disable_registrations' => [
            'label'       => '新規登録を停止',
            'description' => 'チェックすると新規登録が停止され、管理者のみがパイロットを追加できます',
        ],
        'auto_language_detection' => [
            'label'       => '言語の自動判定',
            'description' => 'チェックすると、ブラウザの設定からアプリの言語を判定します',
        ],
    ],
    'authentication' => [
        'two_factor_enabled' => [
            'label'       => '二要素認証',
            'description' => 'パイロットが認証アプリとリカバリーコードでアカウントを保護できるようにします。オフにすると新たに有効化できなくなりますが、すでに使用しているパイロットには引き続きコードを求めます',
        ],
        'passkeys_enabled' => [
            'label'       => 'パスキー',
            'description' => 'パイロットがパスキーを追加してサインインできるようにします。APP_URLのドメインでHTTPSが必要です',
        ],
    ],
    'captcha' => [
        'enabled' => [
            'label'       => 'hCaptchaを有効化',
            'description' => 'hCaptchaを有効にするかどうかです',
        ],
        'site_key' => [
            'label'       => 'hCaptchaサイトキー',
            'description' => 'あなたのhCaptchaサイトキーです',
        ],
        'secret_key' => [
            'label'       => 'hCaptchaシークレットキー',
            'description' => 'あなたのhCaptchaシークレットキーです',
        ],
    ],
    'units' => [
        'currency' => [
            'label'       => '通貨',
            'description' => '使用する通貨です',
        ],
        'distance' => [
            'label'       => '距離の単位',
            'description' => '表示に使う距離の単位です',
        ],
        'weight' => [
            'label'       => '重量の単位',
            'description' => '表示に使う重量の単位です',
        ],
        'speed' => [
            'label'       => '速度の単位',
            'description' => '表示に使う速度の単位です',
        ],
        'altitude' => [
            'label'       => '高度の単位',
            'description' => '表示に使う高度の単位です',
        ],
        'fuel' => [
            'label'       => '燃料の単位',
            'description' => '表示に使う燃料の単位です',
        ],
        'volume' => [
            'label'       => '容量の単位',
            'description' => '表示に使う容量の単位です',
        ],
        'temperature' => [
            'label'       => '温度の単位',
            'description' => '温度の単位です',
        ],
    ],
    'livemap' => [
        'live_time' => [
            'label'       => '完了フライトの表示時間',
            'description' => 'フライトが進行中でなくなってから地図に残る時間(分)です',
        ],
        'idle_time' => [
            'label'       => '停止フライトの表示時間',
            'description' => '動いていないフライトが地図に残る時間(分)です。一時停止中のフライトと、事前提出して未出発のフライトが対象です',
        ],
        'center_coords' => [
            'label'       => '中心座標',
            'description' => '地図の中心位置です。緯度,経度(LAT,LON)の形式で入力してください',
        ],
        'default_zoom' => [
            'label'       => '初期ズーム',
            'description' => '地図の初期ズームレベルです',
        ],
        'update_interval' => [
            'label'       => '更新間隔',
            'description' => 'ライブマップのデータを更新する頻度です',
        ],
    ],
    'map' => [
        'custom_style_api_key' => [
            'label'       => 'カスタムスタイルのAPIキー',
            'description' => '必要な場合に、カスタムスタイルURLのタイルリクエストに付けるAPIキーです',
        ],
    ],
    'airports' => [
        'auto_airport_lookup' => [
            'label'       => '空港の自動検索',
            'description' => '空港が未登録の場合、運航スケジュールの追加時に検索を試みます',
        ],
        'allow_unadded_airports' => [
            'label'       => '未登録の空港を許可',
            'description' => '未登録の空港が使われた場合、検索して追加します',
        ],
        'default_ground_handling_cost' => [
            'label'       => '地上ハンドリング費用の標準値',
            'description' => '空港に地上ハンドリング費用が設定されていない場合の標準値です',
        ],
        'default_jet_a_fuel_cost' => [
            'label'       => 'Jet A燃料費の標準値',
            'description' => '空港にJet A燃料費が設定されていない場合の標準値です',
        ],
        'default_100ll_fuel_cost' => [
            'label'       => '100LL燃料費の標準値',
            'description' => '空港に100LL燃料費が設定されていない場合の標準値です',
        ],
        'default_mogas_fuel_cost' => [
            'label'       => 'MOGAS燃料費の標準値',
            'description' => '空港にMOGAS燃料費が設定されていない場合の標準値です',
        ],
    ],
    'bids' => [
        'disable_flight_on_bid' => [
            'label'       => '予約されたフライトを無効化',
            'description' => 'フライトが予約されると、他の人は予約できなくなります',
        ],
        'allow_multiple_bids' => [
            'label'       => '複数予約を許可',
            'description' => '複数のフライトを予約できるかどうかです',
        ],
        'expire_time' => [
            'label'       => '有効期限',
            'description' => '予約が期限切れになるまでの時間数です',
        ],
    ],
    'tours' => [
        'max_in_progress' => [
            'label'       => '同時進行ツアー数の上限',
            'description' => 'パイロットが同時に進行できるツアー数です。0は無制限です',
        ],
        'aircraft_hold_days' => [
            'label'       => '機体のホールド(日数)',
            'description' => 'レグの活動がない場合に、ツアーが機体を確保しておく期間です。0は失効しません',
        ],
    ],
    'activity_feed' => [
        'remove_cancelled_pirep_entries' => [
            'label'       => 'キャンセルされたフライトをフィードから削除',
            'description' => 'PIREPがキャンセルされたら、その項目をアクティビティフィードからすべて削除します',
        ],
        'public_permalinks' => [
            'label'       => 'アクティビティフィードをゲストに表示',
            'description' => 'ゲストはパイロットのプロフィールのアクティビティを閲覧し、項目のリンクを開けます。予約はゲストには表示されません',
        ],
        'guests_can_read_comments' => [
            'label'       => 'PIREPのコメントをゲストに表示',
            'description' => 'ゲストがPIREPのコメントを閲覧できます。投稿できるのはパイロットのみです',
        ],
        'inbox_prune_days' => [
            'label'       => '既読通知の保存期間(日数)',
            'description' => 'パイロットが読んだ通知は、この日数が過ぎると受信トレイから削除されます。未読の通知は保持されます。0にすると既読通知を無期限に保持します',
        ],
    ],
    'flights' => [
        'default_load_factor' => [
            'label'       => '搭載率',
            'description' => 'フライトの標準搭載率(%)です',
        ],
        'load_factor_variance' => [
            'label'       => '搭載率の変動幅',
            'description' => 'フライトごとに搭載率が変動する幅です',
        ],
        'use_cargo_load_factor' => [
            'label'       => '貨物の搭載率を別に設定',
            'description' => '有効にすると、貨物運賃にこれらの値を使用します',
        ],
        'default_cargo_load_factor' => [
            'label'       => '貨物搭載率',
            'description' => 'フライトの標準貨物搭載率(%)です',
        ],
        'cargo_load_factor_variance' => [
            'label'       => '貨物搭載率の変動幅',
            'description' => 'フライトごとに貨物搭載率が変動する幅です',
        ],
    ],
    'operations' => [
        'restrict_aircraft_to_rank' => [
            'label'       => 'ランクで機体を制限',
            'description' => '使用できる機体をユーザーのランクで制限します',
        ],
        'restrict_aircraft_to_typerating' => [
            'label'       => '型式限定で機体を制限',
            'description' => '使用できる機体をユーザーの型式限定で制限します',
        ],
        'only_aircraft_at_dpt_airport' => [
            'label'       => '出発空港の機体に制限',
            'description' => '出発空港にある機体のみ使用できます',
        ],
        'only_company_aircraft' => [
            'label'       => '自社機体のみ許可',
            'description' => 'フライトに機体種が割り当てられていない場合、自社の機体のみを使用します',
        ],
        'block_aircraft' => [
            'label'       => '使用中の機体をロック',
            'description' => '有効にすると、1機の機体は、同時に1つの予約、SimBrief OFP、フライト/PIREPでのみ使用できます',
        ],
        'advanced_fuel' => [
            'label'       => '高度な燃料計算',
            'description' => '燃料費の計算で残燃料を考慮します',
        ],
        'home_hubs_only' => [
            'label'       => 'ハブをホーム空港にする',
            'description' => 'パイロットはハブのみをホーム空港に選べます',
        ],
        'only_flights_from_current' => [
            'label'       => '現在地発のフライトのみ許可',
            'description' => 'パイロットの現在地から出発するフライトのみ許可します',
        ],
        'only_show_flights_from_current' => [
            'label'       => '現在地発のフライトのみ表示',
            'description' => 'パイロットの現在地から出発するフライトのみ表示します',
        ],
        'hide_flights_outside_days' => [
            'label'       => '運航曜日外のフライトを非表示',
            'description' => '本日(UTC)運航しないフライトを非表示にし、予約をブロックします',
        ],
    ],
    'simbrief' => [
        'api_key' => [
            'label'       => 'SimBrief APIキー',
            'description' => 'あなたのSimBrief APIキーです',
        ],
        'only_bids' => [
            'label'       => '予約済みのみ許可',
            'description' => '予約済みのフライトにのみブリーフィングの作成を許可します',
        ],
        'expire_hours' => [
            'label'       => 'SimBriefの有効期限',
            'description' => '未使用のブリーフィングを削除するまでの時間数です',
        ],
        'noncharter_pax_weight' => [
            'label'       => '定期便の旅客重量',
            'description' => 'チャーター以外のフライトの手荷物を除く旅客重量(lbs)です',
        ],
        'noncharter_baggage_weight' => [
            'label'       => '定期便の手荷物重量',
            'description' => 'チャーター以外のフライトの旅客手荷物重量(lbs)です',
        ],
        'charter_pax_weight' => [
            'label'       => 'チャーター便の旅客重量',
            'description' => 'チャーターフライトの手荷物を除く旅客重量(lbs)です',
        ],
        'charter_baggage_weight' => [
            'label'       => 'チャーター便の手荷物重量',
            'description' => 'チャーターフライトの旅客手荷物重量(lbs)です',
        ],
        'callsign' => [
            'label'       => 'ATCコールサインを使用',
            'description' => 'パイロットの識別子をSimBriefのATCコールサインとして使用します',
        ],
        'name_private' => [
            'label'       => 'OFPで匿名化した名前を使用',
            'description' => '匿名化したユーザー名をSimBrief OFPの機長名として使用します',
        ],
        'use_standard_weights' => [
            'label'       => 'phpVMSの重量のみを使用',
            'description' => '有効にすると、(機体データの定義ではなく)phpVMSの旅客重量と手荷物重量のみを使用します',
        ],
        'use_custom_airframes' => [
            'label'       => 'カスタム機体データのみを使用',
            'description' => '有効にすると、(統合リストではなく)phpVMSの機体データのみをフライトプランニングに表示します',
        ],
    ],
    'pireps' => [
        'disable_manual' => [
            'label'       => 'PIREPの手動提出を無効化',
            'description' => 'パイロットがサイトからPIREPを提出できないようにします',
        ],
        'duplicate_check_time' => [
            'label'       => 'PIREPの重複チェック時間',
            'description' => '重複するPIREPを確認する時間(分)です',
        ],
        'tombstone_time' => [
            'label'       => '失効までの時間',
            'description' => '送信が途絶えた進行中のPIREPをキャンセルするまでの時間(時間単位)です。0にすると、経過時間によるキャンセルは行いません',
        ],
        'delete_cancelled_hours' => [
            'label'       => 'キャンセル済みPIREPの削除',
            'description' => 'キャンセルされたPIREPを削除するまでの時間(時間単位)です。0にすると保持します',
        ],
        'delete_rejected_hours' => [
            'label'       => '拒否されたPIREPの削除',
            'description' => '拒否されたPIREPを削除するまでの時間(時間単位)です。0にすると保持します',
        ],
        'handle_diversion' => [
            'label'       => 'PIREPのダイバート処理',
            'description' => 'ダイバートを自動処理します(資産を移動し、回送フライトを作成します)',
        ],
        'auto_accept_flagged' => [
            'label'       => 'フラグ付きPIREPを自動承認',
            'description' => '審査のためフラグが付いたPIREPを、パイロットまたはランクで許可されている場合に自動で承認します。フラグは残ります',
        ],
    ],
    'pilots' => [
        'id_length' => [
            'label'       => 'パイロットIDの桁数',
            'description' => 'パイロットIDの長さです',
        ],
        'id_code' => [
            'label'       => 'パイロットIDコード',
            'description' => 'パイロットIDに使う固定のICAOコードです',
        ],
        'id_range_enabled' => [
            'label'       => 'パイロットIDの範囲を有効化',
            'description' => '新規に割り当てるパイロットIDを指定の番号範囲に制限します',
        ],
        'id_range_start' => [
            'label'       => '範囲の開始番号',
            'description' => '範囲を有効にした場合に割り当てる最小のパイロットIDです',
        ],
        'id_range_end' => [
            'label'       => '範囲の終了番号',
            'description' => '範囲を有効にした場合に割り当てる最大のパイロットIDです',
        ],
        'id_fill_gaps' => [
            'label'       => 'パイロットIDの欠番を埋める',
            'description' => '最大値に加算し続けるのではなく、使用可能な最小のパイロットIDを割り当てます',
        ],
        'id_reuse_deleted' => [
            'label'       => '削除ユーザーのパイロットIDを再利用',
            'description' => '削除されたパイロットのIDを新しいパイロットに割り当てることを許可します',
        ],
        'auto_accept' => [
            'label'       => '新規パイロットを自動承認',
            'description' => 'パイロットの登録時に自動的に承認します',
        ],
        'auto_leave_days' => [
            'label'       => '休暇扱いにするまでの日数',
            'description' => 'N日間活動がないパイロットの状態を自動的に休暇中にします',
        ],
        'hide_inactive' => [
            'label'       => '非アクティブなパイロットを非表示',
            'description' => '公開画面に非アクティブなパイロットを表示しません',
        ],
        'restrict_to_company' => [
            'label'       => 'フライトを自社に制限',
            'description' => 'フライトをユーザーの所属エアラインに制限します',
        ],
        'allow_transfer_hours' => [
            'label'       => '転入時間を許可',
            'description' => '登録ページで転入時間を指定し、プロフィールページに表示できるようにします',
        ],
        'count_transfer_hours' => [
            'label'       => '転入時間を計算に含める',
            'description' => 'ランクや合計時間などの計算に転入時間を含めます',
        ],
    ],
    'notifications' => [
        'discord_public_route' => [
            'label'       => 'Discordの公開送信先',
            'description' => '公開通知の送信先です。DiscordのWebhook URL、またはボットで投稿するチャンネルIDを指定します(チャンネルIDにはDISCORD_BOT_TOKENの設定が必要です)',
        ],
        'discord_private_route' => [
            'label'       => 'Discordの非公開送信先',
            'description' => '非公開(スタッフ向け)通知の送信先です。DiscordのWebhook URL、またはボットで投稿するチャンネルIDを指定します(チャンネルIDにはDISCORD_BOT_TOKENの設定が必要です)',
        ],
        'discord_color_success' => [
            'label'       => 'Discordの色(成功)',
            'description' => 'PIREPの提出、アワード、ランク変更、ツアー完了、月次財務、ニュース、新規ユーザーのメッセージ',
        ],
        'discord_color_warning' => [
            'label'       => 'Discordの色(進行中)',
            'description' => '通常のフライト状況更新のメッセージ',
        ],
        'discord_color_error' => [
            'label'       => 'Discordの色(問題)',
            'description' => 'ダイバート、キャンセル、一時停止、緊急事態のメッセージ',
        ],
        'discord_pirep_status' => [
            'label'       => 'DiscordのPIREPメッセージ(公開)',
            'description' => 'PIREPの状況メッセージです(主なイベントのみ送信します)',
        ],
        'mail_pirep_admin' => [
            'label'       => 'PIREP提出(管理者)',
            'description' => 'PIREPの提出を管理者にメールで通知します',
        ],
        'mail_pirep_user_ack' => [
            'label'       => 'PIREP承認(パイロット)',
            'description' => 'PIREPの承認をパイロットにメールで通知します',
        ],
        'mail_pirep_user_rej' => [
            'label'       => 'PIREP拒否(パイロット)',
            'description' => 'PIREPの拒否をパイロットにメールで通知します',
        ],
        'mail_news' => [
            'label'       => 'ニュースメール',
            'description' => '全メンバーにニュースメールを送信します',
        ],
        'discord_award_awarded' => [
            'label'       => 'Discordの受賞メッセージ(公開)',
            'description' => 'ユーザーが賞を受賞したときにDiscordに通知します',
        ],
        'discord_user_rank_changed' => [
            'label'       => 'Discordのランク変更通知(公開)',
            'description' => 'ユーザーのランクが変わったときにDiscordに通知します',
        ],
        'discord_pirep_diverted' => [
            'label'       => 'DiscordのPIREPダイバート通知(公開)',
            'description' => 'PIREPがダイバートになったときにDiscordに通知します',
        ],
        'discord_pirep_filed' => [
            'label'       => 'DiscordのPIREP提出メッセージ(公開)',
            'description' => 'PIREPが提出されたときにDiscordに通知します',
        ],
        'discord_tour_completed' => [
            'label'       => 'Discordのツアー完了通知(公開)',
            'description' => 'パイロットがツアーを完了したときにDiscordに通知します',
        ],
        'discord_news' => [
            'label'       => 'Discordのニュース通知(公開)',
            'description' => '公開ニュースが告知されたときにDiscordに通知します',
        ],
        'discord_user_registered' => [
            'label'       => 'Discordの新規ユーザー通知(非公開)',
            'description' => '新規ユーザーが登録してメールアドレスを確認したときに、スタッフ用チャンネルに通知します',
        ],
        'discord_monthly_finances' => [
            'label'       => 'Discordの月次財務(非公開)',
            'description' => '毎月1日に、各航空会社の前月の収入、支出、収支をスタッフ用チャンネルに送信します',
        ],
    ],
    'fares' => [
        'auto_price' => [
            'label'       => '運賃の自動価格設定',
            'description' => '設定された料金/機体種/フライトの価格を使わず、距離、座席クラス、エアラインの種類からPIREPの運賃を計算します',
        ],
        'low_cost_multiplier' => [
            'label'       => '格安航空会社の倍率',
            'description' => 'PIREPのエアラインが格安航空会社に設定されている場合に、自動運賃に掛ける倍率です',
        ],
    ],
    'cron' => [
        'random_id' => [
            'label'       => 'CronのランダムID',
            'description' => '',
        ],
    ],
    'registry' => [
        'va_global_id' => [
            'label'       => 'VAグローバルID',
            'description' => '',
        ],
        'public_key' => [
            'label'       => 'レジストリ公開鍵',
            'description' => '',
        ],
    ],
    'branding' => [
        'brand_color' => [
            'label'       => 'ブランドカラー',
            'description' => '',
        ],
    ],
    'errors' => [
        'bid_expiry_negative' => '予約の有効期限に負の値は指定できません。',
    ],
];
