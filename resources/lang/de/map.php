<?php

declare(strict_types=1);

return [
    // Admin map layers resource
    'layer'                   => 'Kartenebene',
    'layers'                  => 'Kartenebenen',
    'layer_name'              => 'Name',
    'layer_type'              => 'Typ',
    'layer_type_hint'         => 'Ein WMS-Endpunkt ist eine Rasterebene, deren URL-Vorlage den Query-String enthält – einen eigenen WMS-Typ gibt es nicht.',
    'layer_type_raster'       => 'Raster',
    'layer_type_vector'       => 'Vektor',
    'layer_type_basemap'      => 'Basiskarte',
    'layer_url_template'      => 'URL-Vorlage',
    'layer_url_template_hint' => 'z. B. https://example.com/{z}/{x}/{y}.png oder eine WMS-URL mit dem Platzhalter {bbox-epsg-3857}',
    'layer_attribution'       => 'Quellenangabe',
    'layer_attribution_hint'  => 'Erforderlich – die Quellenzeile, die Benutzern angezeigt wird. Die meisten Kachelanbieter verlangen dies.',
    'layer_min_zoom'          => 'Min. Zoom',
    'layer_max_zoom'          => 'Max. Zoom',
    'layer_opacity'           => 'Deckkraft',
    'layer_api_key'           => 'API Key',
    'layer_api_key_hint'      => 'Kein Geheimnis – der Browser lädt Kacheln direkt, und jeder Kachelschlüssel ist grundsätzlich auf Referrer beschränkt.',
    'layer_enabled'           => 'Aktiviert',

    // Basemap settings (Settings page, "map" group)
    'basemap_voyager'     => 'Carto Voyager (hell)',
    'basemap_dark_matter' => 'Carto Dark Matter (dunkel)',
    'basemap_vacentral'   => 'vacentral',
    'basemap_esri'        => 'ESRI World Imagery (Satellit)',
    'basemap_custom'      => 'Eigener Stil…',

    'basemaps'                 => 'Basiskarten',
    'basemaps_hint'            => 'Der Kartenstil selbst, der mit dem Theme des Panels wechselt. Overlays werden als Ebenen in der Tabelle hinter diesem Drawer konfiguriert.',
    'basemaps_saved'           => 'Basiskarten gespeichert',
    'basemap_light'            => 'Heller Stil',
    'basemap_light_hint'       => 'Wird verwendet, wenn das Panel im Hellmodus ist.',
    'basemap_dark'             => 'Dunkler Stil',
    'basemap_dark_hint'        => 'Wird verwendet, wenn das Panel im Dunkelmodus ist.',
    'basemap_custom_url_light' => 'URL für eigenen hellen Stil',
    'basemap_custom_url_dark'  => 'URL für eigenen dunklen Stil',

    'test_style'             => 'Stil testen',
    'test_style_success'     => 'Stil erfolgreich geladen',
    'test_style_failed'      => 'Stiltest fehlgeschlagen',
    'test_style_no_url'      => 'Gib zuerst eine URL für den eigenen Stil ein.',
    'test_style_unreachable' => 'Diese URL ist nicht erreichbar.',
    'test_style_bad_status'  => 'Der Server hat mit Status :status geantwortet.',
    'test_style_invalid'     => 'Diese Antwort ist kein gültiges maplibre-Stildokument.',
    'navaid_type'            => [
        'loc'          => 'Localizer',
        'loc_dme'      => 'Localizer DME',
        'ndb'          => 'Ungerichtetes Funkfeuer (NDB)',
        'unknown'      => 'Unbekannt',
        'inner_marker' => 'Inner Marker',
        'outer_marker' => 'Outer Marker',
        'fix'          => 'Fix',
    ],
];
