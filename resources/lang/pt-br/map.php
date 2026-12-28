<?php

declare(strict_types=1);

return [
    // Admin map layers resource
    'layer'                   => 'Camada de mapa',
    'layers'                  => 'Camadas de mapa',
    'layer_name'              => 'Nome',
    'layer_type'              => 'Tipo',
    'layer_type_hint'         => 'Um endpoint WMS é uma camada raster cujo modelo de URL contém a query string — não há um tipo WMS separado.',
    'layer_type_raster'       => 'Raster',
    'layer_type_vector'       => 'Vetorial',
    'layer_type_basemap'      => 'Mapa base',
    'layer_url_template'      => 'Modelo de URL',
    'layer_url_template_hint' => 'ex.: https://example.com/{z}/{x}/{y}.png, ou uma URL WMS com o placeholder {bbox-epsg-3857}',
    'layer_attribution'       => 'Atribuição',
    'layer_attribution_hint'  => 'Obrigatório — a linha de créditos exibida aos usuários. A maioria dos provedores de tiles exige isso.',
    'layer_min_zoom'          => 'Zoom mín.',
    'layer_max_zoom'          => 'Zoom máx.',
    'layer_opacity'           => 'Opacidade',
    'layer_api_key'           => 'Chave API',
    'layer_api_key_hint'      => 'Não é um segredo — o navegador busca os tiles diretamente, e qualquer chave de tiles é, por concepção, restrita por referrer.',
    'layer_enabled'           => 'Ativada',

    // Basemap settings (Settings page, "map" group)
    'basemap_voyager'     => 'Carto Voyager (claro)',
    'basemap_dark_matter' => 'Carto Dark Matter (escuro)',
    'basemap_vacentral'   => 'vacentral',
    'basemap_esri'        => 'ESRI World Imagery (satélite)',
    'basemap_custom'      => 'Estilo personalizado…',

    'basemaps'                 => 'Mapas base',
    'basemaps_hint'            => 'O próprio estilo do mapa, alternado junto com o tema do painel. As sobreposições são configuradas como camadas na tabela atrás desta gaveta.',
    'basemaps_saved'           => 'Mapas base salvos',
    'basemap_light'            => 'Estilo claro',
    'basemap_light_hint'       => 'Usado quando o painel está no modo claro.',
    'basemap_dark'             => 'Estilo escuro',
    'basemap_dark_hint'        => 'Usado quando o painel está no modo escuro.',
    'basemap_custom_url_light' => 'URL do estilo claro personalizado',
    'basemap_custom_url_dark'  => 'URL do estilo escuro personalizado',

    'test_style'             => 'Testar estilo',
    'test_style_success'     => 'Estilo carregado com sucesso',
    'test_style_failed'      => 'Falha no teste do estilo',
    'test_style_no_url'      => 'Informe primeiro a URL de um estilo personalizado.',
    'test_style_unreachable' => 'Não foi possível acessar essa URL.',
    'test_style_bad_status'  => 'O servidor respondeu com o status :status.',
    'test_style_invalid'     => 'Essa resposta não é um documento de estilo maplibre válido.',
    'navaid_type'            => [
        'loc'          => 'Localizador',
        'loc_dme'      => 'Localizador DME',
        'ndb'          => 'Radiofarol não direcional',
        'unknown'      => 'Desconhecido',
        'inner_marker' => 'Marcador interno',
        'outer_marker' => 'Marcador externo',
        'fix'          => 'Fixo',
    ],
];
