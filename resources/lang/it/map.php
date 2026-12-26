<?php

declare(strict_types=1);

return [
    // Admin map layers resource
    'layer'                   => 'Livello mappa',
    'layers'                  => 'Livelli mappa',
    'layer_name'              => 'Nome',
    'layer_type'              => 'Tipo',
    'layer_type_hint'         => 'Un endpoint WMS è un livello raster il cui template URL contiene la query string: non esiste un tipo WMS separato.',
    'layer_type_raster'       => 'Raster',
    'layer_type_vector'       => 'Vettoriale',
    'layer_type_basemap'      => 'Mappa di base',
    'layer_url_template'      => 'Template URL',
    'layer_url_template_hint' => 'es. https://example.com/{z}/{x}/{y}.png, oppure un URL WMS con il segnaposto {bbox-epsg-3857}',
    'layer_attribution'       => 'Attribuzione',
    'layer_attribution_hint'  => 'Obbligatoria: la riga di credito mostrata agli utenti. La maggior parte dei fornitori di tile la richiede.',
    'layer_min_zoom'          => 'Zoom min.',
    'layer_max_zoom'          => 'Zoom max',
    'layer_opacity'           => 'Opacità',
    'layer_api_key'           => 'Chiave API',
    'layer_api_key_hint'      => 'Non è un segreto: il browser scarica le tile direttamente, e ogni chiave per tile è per sua natura limitata al referrer.',
    'layer_enabled'           => 'Attivato',

    // Basemap settings (Settings page, "map" group)
    'basemap_voyager'     => 'Carto Voyager (chiaro)',
    'basemap_dark_matter' => 'Carto Dark Matter (scuro)',
    'basemap_vacentral'   => 'vacentral',
    'basemap_esri'        => 'ESRI World Imagery (satellite)',
    'basemap_custom'      => 'Stile personalizzato…',

    'basemaps'                 => 'Mappe di base',
    'basemaps_hint'            => 'Lo stile stesso della mappa, che cambia con il tema del pannello. Le sovrapposizioni si configurano come livelli nella tabella dietro questo pannello laterale.',
    'basemaps_saved'           => 'Mappe di base salvate',
    'basemap_light'            => 'Stile chiaro',
    'basemap_light_hint'       => 'Usato quando il pannello è in modalità chiara.',
    'basemap_dark'             => 'Stile scuro',
    'basemap_dark_hint'        => 'Usato quando il pannello è in modalità scura.',
    'basemap_custom_url_light' => 'URL dello stile chiaro personalizzato',
    'basemap_custom_url_dark'  => 'URL dello stile scuro personalizzato',

    'test_style'             => 'Prova stile',
    'test_style_success'     => 'Stile caricato correttamente',
    'test_style_failed'      => 'Prova dello stile non riuscita',
    'test_style_no_url'      => "Inserisci prima l'URL di uno stile personalizzato.",
    'test_style_unreachable' => "Impossibile raggiungere quell'URL.",
    'test_style_bad_status'  => 'Il server ha risposto con lo stato :status.',
    'test_style_invalid'     => 'La risposta non è un documento di stile maplibre valido.',
    'navaid_type'            => [
        'loc'          => 'Localizzatore',
        'loc_dme'      => 'Localizzatore DME',
        'ndb'          => 'Radiofaro non direzionale',
        'unknown'      => 'Sconosciuto',
        'inner_marker' => 'Inner marker',
        'outer_marker' => 'Outer marker',
        'fix'          => 'Fix',
    ],
];
