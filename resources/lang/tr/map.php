<?php

declare(strict_types=1);

return [
    // Admin map layers resource
    'layer'                   => 'Harita Katmanı',
    'layers'                  => 'Harita Katmanları',
    'layer_name'              => 'Ad',
    'layer_type'              => 'Tür',
    'layer_type_hint'         => 'WMS uç noktası, URL şablonunda sorgu dizesini taşıyan bir raster katmandır; ayrı bir WMS türü yoktur.',
    'layer_type_raster'       => 'Raster',
    'layer_type_vector'       => 'Vektör',
    'layer_type_basemap'      => 'Altlık harita',
    'layer_url_template'      => 'URL Şablonu',
    'layer_url_template_hint' => "Örn. https://example.com/{z}/{x}/{y}.png veya {bbox-epsg-3857} yer tutuculu bir WMS URL'si",
    'layer_attribution'       => 'Atıf',
    'layer_attribution_hint'  => 'Zorunlu — kullanıcılara gösterilen kaynak satırı. Çoğu karo sağlayıcısı bunu şart koşar.',
    'layer_min_zoom'          => 'En Az Yakınlaştırma',
    'layer_max_zoom'          => 'En Fazla Yakınlaştırma',
    'layer_opacity'           => 'Opaklık',
    'layer_api_key'           => 'API Anahtarı',
    'layer_api_key_hint'      => 'Gizli değildir — tarayıcı karoları doğrudan alır ve tüm karo anahtarları yapısı gereği yönlendiren adresle sınırlıdır.',
    'layer_enabled'           => 'Etkin',

    // Basemap settings (Settings page, "map" group)
    'basemap_voyager'     => 'Carto Voyager (açık)',
    'basemap_dark_matter' => 'Carto Dark Matter (koyu)',
    'basemap_vacentral'   => 'vacentral',
    'basemap_esri'        => 'ESRI World Imagery (uydu)',
    'basemap_custom'      => 'Özel stil…',

    'basemaps'                 => 'Altlık Haritalar',
    'basemaps_hint'            => 'Panel temasıyla değişen harita stilinin kendisi. Bindirmeler bu çekmecenin arkasındaki tabloda katman olarak yapılandırılır.',
    'basemaps_saved'           => 'Altlık haritalar kaydedildi',
    'basemap_light'            => 'Açık stil',
    'basemap_light_hint'       => 'Panel açık moddayken kullanılır.',
    'basemap_dark'             => 'Koyu stil',
    'basemap_dark_hint'        => 'Panel koyu moddayken kullanılır.',
    'basemap_custom_url_light' => "Özel açık stil URL'si",
    'basemap_custom_url_dark'  => "Özel koyu stil URL'si",

    'test_style'             => 'Stili sına',
    'test_style_success'     => 'Stil başarıyla yüklendi',
    'test_style_failed'      => 'Stil testi başarısız',
    'test_style_no_url'      => "Önce özel bir stil URL'si girin.",
    'test_style_unreachable' => "Bu URL'ye ulaşılamadı.",
    'test_style_bad_status'  => 'Sunucu :status durum koduyla yanıt verdi.',
    'test_style_invalid'     => 'Bu yanıt geçerli bir maplibre stil belgesi değil.',
    'navaid_type'            => [
        'loc'          => 'Localizer',
        'loc_dme'      => 'Localizer DME',
        'ndb'          => 'Yönsüz Radyo Vericisi (NDB)',
        'unknown'      => 'Bilinmiyor',
        'inner_marker' => 'İç Marker',
        'outer_marker' => 'Dış Marker',
        'fix'          => 'Fix',
    ],
];
