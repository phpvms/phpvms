<?php

declare(strict_types=1);

return [
    // Admin map layers resource
    'layer'                   => 'Couche de carte',
    'layers'                  => 'Couches de carte',
    'layer_name'              => 'Nom',
    'layer_type'              => 'Type',
    'layer_type_hint'         => 'Un point d’accès WMS est une couche raster dont le modèle d’URL contient la chaîne de requête — il n’existe pas de type WMS distinct.',
    'layer_type_raster'       => 'Raster',
    'layer_type_vector'       => 'Vectorielle',
    'layer_type_basemap'      => 'Fond de carte',
    'layer_url_template'      => 'Modèle d’URL',
    'layer_url_template_hint' => 'par ex. https://example.com/{z}/{x}/{y}.png, ou une URL WMS avec un espace réservé {bbox-epsg-3857}',
    'layer_attribution'       => 'Attribution',
    'layer_attribution_hint'  => 'Obligatoire — la mention de crédit affichée aux utilisateurs. La plupart des fournisseurs de tuiles l’exigent.',
    'layer_min_zoom'          => 'Zoom min.',
    'layer_max_zoom'          => 'Zoom max.',
    'layer_opacity'           => 'Opacité',
    'layer_api_key'           => 'Clé d’API',
    'layer_api_key_hint'      => 'Ce n’est pas un secret : le navigateur récupère les tuiles directement, et toute clé de tuiles est par nature restreinte au référent.',
    'layer_enabled'           => 'Activée',

    // Basemap settings (Settings page, "map" group)
    'basemap_voyager'     => 'Carto Voyager (clair)',
    'basemap_dark_matter' => 'Carto Dark Matter (sombre)',
    'basemap_vacentral'   => 'vacentral',
    'basemap_esri'        => 'ESRI World Imagery (satellite)',
    'basemap_custom'      => 'Style personnalisé…',

    'basemaps'                 => 'Fonds de carte',
    'basemaps_hint'            => 'Le style de la carte elle-même, changé avec le thème de l’administration. Les surcouches se configurent comme des couches dans le tableau derrière ce panneau.',
    'basemaps_saved'           => 'Fonds de carte enregistrés',
    'basemap_light'            => 'Style clair',
    'basemap_light_hint'       => 'Utilisé lorsque l’administration est en mode clair.',
    'basemap_dark'             => 'Style sombre',
    'basemap_dark_hint'        => 'Utilisé lorsque l’administration est en mode sombre.',
    'basemap_custom_url_light' => 'URL du style clair personnalisé',
    'basemap_custom_url_dark'  => 'URL du style sombre personnalisé',

    'test_style'             => 'Tester le style',
    'test_style_success'     => 'Style chargé avec succès',
    'test_style_failed'      => 'Échec du test du style',
    'test_style_no_url'      => 'Saisissez d’abord l’URL d’un style personnalisé.',
    'test_style_unreachable' => 'Impossible d’accéder à cette URL.',
    'test_style_bad_status'  => 'Le serveur a répondu avec le statut :status.',
    'test_style_invalid'     => 'Cette réponse n’est pas un document de style maplibre valide.',
    'navaid_type'            => [
        'loc'          => 'Localizer',
        'loc_dme'      => 'Localizer DME',
        'ndb'          => 'Radiobalise NDB',
        'unknown'      => 'Inconnu',
        'inner_marker' => 'Radioborne intérieure',
        'outer_marker' => 'Radioborne extérieure',
        'fix'          => 'Point de route',
    ],
];
