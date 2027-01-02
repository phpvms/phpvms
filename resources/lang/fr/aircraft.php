<?php

declare(strict_types=1);

return [
    'registration' => 'Immatriculation',
    'last_landing' => 'Dernier atterrissage',
    'hex_code'     => 'Code hexa',
    'use_subfleet' => 'Utiliser la sous-flotte',
    'duplicate'    => 'Dupliquer',
    'duplicated'   => 'Avion dupliqué',
    'generate'     => [
        'registration' => 'Générer une immatriculation',
        'selcal'       => 'Générer un SELCAL',
        'fin'          => 'Générer un FIN',
        'hex_code'     => 'Générer un code hexa',
    ],
    'icao'          => 'ICAO',
    'held_by'       => 'Bloqué par',
    'available'     => 'Disponible',
    'no_expiry'     => 'Sans expiration',
    'hold_note'     => 'Pour :pilot · jusqu’à :until',
    'release_hold'  => 'Lever le blocage',
    'hold_released' => 'Blocage levé',
    // Shown when a unique value belongs to a soft-deleted aircraft
    'taken_by_deleted' => 'Déjà utilisé par l’avion supprimé ":aircraft". Pour le restaurer ou le supprimer définitivement, ouvrez la sous-flotte ":subfleet" et activez le filtre "Enregistrements supprimés".',
    // Shown when a subfleet moves to an airline that has one of its FINs
    'fins_taken' => 'Cette compagnie a déjà des avions avec ces FIN : :fins',
    'hold_label' => [
        'bid'   => 'Réservation : :flight (:pilot)',
        'ofp'   => 'Plan de vol : :flight (:pilot)',
        'pirep' => 'PIREP : :flight (:pilot)',
        'tour'  => 'Tour : :name (:pilot)',
    ],
    'weights' => [
        'dow'  => 'Masse à vide opérationnel (DOW/OEW)',
        'mzfw' => 'Masse maximale sans carburant (MZFW)',
        'mtow' => 'Masse maximale au décollage (MTOW)',
        'mlw'  => 'Masse maximale à l’atterrissage (MLW)',
    ],
    'status' => [
        'active'      => 'Actif',
        'maintenance' => 'Maintenance',
        'stored'      => 'Stocké',
        'retired'     => 'Retiré',
        'scrapped'    => 'Démantelé',
        'written'     => 'Désaffecté',
    ],
    'state' => [
        'parked' => 'Au sol',
        'in_use' => 'En service',
        'in_air' => 'En vol',
    ],
    'airframe_source' => [
        'internal' => 'Personnalisé',
    ],
    'held_by_holder'      => 'Cet avion est bloqué par :holder',
    'held_by_another'     => 'Cet avion est bloqué par un autre détenteur',
    'release_hold_denied' => 'Seul le super administrateur peut lever le blocage d’un avion.',
];
