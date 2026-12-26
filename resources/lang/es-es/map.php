<?php

declare(strict_types=1);

return [
    // Admin map layers resource
    'layer'                   => 'Capa de mapa',
    'layers'                  => 'Capas de mapa',
    'layer_name'              => 'Nombre',
    'layer_type'              => 'Tipo',
    'layer_type_hint'         => 'Un endpoint WMS es una capa ráster cuya plantilla de URL incluye la cadena de consulta; no hay un tipo WMS aparte.',
    'layer_type_raster'       => 'Ráster',
    'layer_type_vector'       => 'Vectorial',
    'layer_type_basemap'      => 'Mapa base',
    'layer_url_template'      => 'Plantilla de URL',
    'layer_url_template_hint' => 'p. ej. https://example.com/{z}/{x}/{y}.png, o una URL WMS con un marcador {bbox-epsg-3857}',
    'layer_attribution'       => 'Atribución',
    'layer_attribution_hint'  => 'Obligatorio: la línea de créditos que se muestra a los usuarios. La mayoría de proveedores de teselas la exigen.',
    'layer_min_zoom'          => 'Zoom mínimo',
    'layer_max_zoom'          => 'Zoom máximo',
    'layer_opacity'           => 'Opacidad',
    'layer_api_key'           => 'Clave API',
    'layer_api_key_hint'      => 'No es un secreto: el navegador descarga las teselas directamente y cualquier clave de teselas está restringida por referrer por diseño.',
    'layer_enabled'           => 'Activada',

    // Basemap settings (Settings page, "map" group)
    'basemap_voyager'     => 'Carto Voyager (claro)',
    'basemap_dark_matter' => 'Carto Dark Matter (oscuro)',
    'basemap_vacentral'   => 'vacentral',
    'basemap_esri'        => 'ESRI World Imagery (satélite)',
    'basemap_custom'      => 'Estilo personalizado…',

    'basemaps'                 => 'Mapas base',
    'basemaps_hint'            => 'El estilo del mapa en sí, que cambia con el tema del panel. Las superposiciones se configuran como capas en la tabla que hay detrás de este panel lateral.',
    'basemaps_saved'           => 'Mapas base guardados',
    'basemap_light'            => 'Estilo claro',
    'basemap_light_hint'       => 'Se usa cuando el panel está en modo claro.',
    'basemap_dark'             => 'Estilo oscuro',
    'basemap_dark_hint'        => 'Se usa cuando el panel está en modo oscuro.',
    'basemap_custom_url_light' => 'URL del estilo claro personalizado',
    'basemap_custom_url_dark'  => 'URL del estilo oscuro personalizado',

    'test_style'             => 'Probar estilo',
    'test_style_success'     => 'Estilo cargado correctamente',
    'test_style_failed'      => 'La prueba del estilo ha fallado',
    'test_style_no_url'      => 'Introduce primero la URL de un estilo personalizado.',
    'test_style_unreachable' => 'No se ha podido acceder a esa URL.',
    'test_style_bad_status'  => 'El servidor ha respondido con el estado :status.',
    'test_style_invalid'     => 'Esa respuesta no es un documento de estilo maplibre válido.',
    'navaid_type'            => [
        'loc'          => 'Localizador',
        'loc_dme'      => 'Localizador DME',
        'ndb'          => 'Radiofaro no direccional',
        'unknown'      => 'Desconocido',
        'inner_marker' => 'Baliza interior',
        'outer_marker' => 'Baliza exterior',
        'fix'          => 'Fijo',
    ],
];
