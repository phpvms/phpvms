<?php

declare(strict_types=1);

return [
    // Admin map layers resource
    'layer'                   => '地図レイヤー',
    'layers'                  => '地図レイヤー',
    'layer_name'              => '名前',
    'layer_type'              => '種類',
    'layer_type_hint'         => 'WMSエンドポイントは、URLテンプレートにクエリ文字列を含むラスターレイヤーです。WMSという別の種類はありません。',
    'layer_type_raster'       => 'ラスター',
    'layer_type_vector'       => 'ベクター',
    'layer_type_basemap'      => 'ベースマップ',
    'layer_url_template'      => 'URLテンプレート',
    'layer_url_template_hint' => '例: https://example.com/{z}/{x}/{y}.png、または {bbox-epsg-3857} プレースホルダーを含むWMSのURL',
    'layer_attribution'       => '帰属表示',
    'layer_attribution_hint'  => '必須です。ユーザーに表示するクレジット表記です。ほとんどのタイル提供元が要求しています。',
    'layer_min_zoom'          => '最小ズーム',
    'layer_max_zoom'          => '最大ズーム',
    'layer_opacity'           => '不透明度',
    'layer_api_key'           => 'APIキー',
    'layer_api_key_hint'      => '秘密情報ではありません。ブラウザがタイルを直接取得するため、タイル用のキーはリファラー制限を前提としています。',
    'layer_enabled'           => '有効',

    // Basemap settings (Settings page, "map" group)
    'basemap_voyager'     => 'Carto Voyager(ライト)',
    'basemap_dark_matter' => 'Carto Dark Matter(ダーク)',
    'basemap_vacentral'   => 'vacentral',
    'basemap_esri'        => 'ESRI World Imagery(衛星)',
    'basemap_custom'      => 'カスタムスタイル…',

    'basemaps'                 => 'ベースマップ',
    'basemaps_hint'            => '地図のスタイル本体で、パネルのテーマに合わせて切り替わります。オーバーレイは、このドロワーの背後の表でレイヤーとして設定します。',
    'basemaps_saved'           => 'ベースマップを保存しました',
    'basemap_light'            => 'ライトスタイル',
    'basemap_light_hint'       => 'パネルがライトモードのときに使用します。',
    'basemap_dark'             => 'ダークスタイル',
    'basemap_dark_hint'        => 'パネルがダークモードのときに使用します。',
    'basemap_custom_url_light' => 'カスタムライトスタイルのURL',
    'basemap_custom_url_dark'  => 'カスタムダークスタイルのURL',

    'test_style'             => 'スタイルをテスト',
    'test_style_success'     => 'スタイルを読み込めました',
    'test_style_failed'      => 'スタイルのテストに失敗しました',
    'test_style_no_url'      => '先にカスタムスタイルのURLを入力してください。',
    'test_style_unreachable' => 'そのURLに接続できませんでした。',
    'test_style_bad_status'  => 'サーバーがステータス :status を返しました。',
    'test_style_invalid'     => 'その応答は有効なMapLibreスタイルドキュメントではありません。',
    'navaid_type'            => [
        'loc'          => 'ローカライザー',
        'loc_dme'      => 'ローカライザーDME',
        'ndb'          => '無指向性無線標識',
        'unknown'      => '不明',
        'inner_marker' => 'インナーマーカー',
        'outer_marker' => 'アウターマーカー',
        'fix'          => 'フィックス',
    ],
];
