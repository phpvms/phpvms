<?php

declare(strict_types=1);

return [
    'registration' => 'Kennzeichen',
    'last_landing' => 'Letzte Landung',
    'hex_code'     => 'Hex-Code',
    'use_subfleet' => 'Teilflotte verwenden',
    'duplicate'    => 'Duplizieren',
    'duplicated'   => 'Flugzeug dupliziert',
    'generate'     => [
        'registration' => 'Kennzeichen erzeugen',
        'selcal'       => 'SELCAL erzeugen',
        'fin'          => 'FIN erzeugen',
        'hex_code'     => 'Hex-Code erzeugen',
    ],
    'icao'          => 'ICAO',
    'held_by'       => 'Reserviert von',
    'available'     => 'Verfügbar',
    'no_expiry'     => 'Läuft nicht ab',
    'hold_note'     => 'Für :pilot · bis :until',
    'release_hold'  => 'Reservierung aufheben',
    'hold_released' => 'Reservierung aufgehoben',
    // Shown when a unique value belongs to a soft-deleted aircraft
    'taken_by_deleted' => 'Wird bereits vom gelöschten Flugzeug ":aircraft" verwendet. Um es wiederherzustellen oder endgültig zu löschen, öffne die Teilflotte ":subfleet" und setze den Filter "Gelöschte Einträge".',
    // Shown when a subfleet moves to an airline that has one of its FINs
    'fins_taken' => 'Diese Airline hat bereits Flugzeuge mit diesen FINs: :fins',
    'hold_label' => [
        'bid'   => 'Buchung: :flight (:pilot)',
        'ofp'   => 'Flugplan: :flight (:pilot)',
        'pirep' => 'PIREP: :flight (:pilot)',
        'tour'  => 'Tour: :name (:pilot)',
    ],
    'weights' => [
        'dow'  => 'Leergewicht (DOW/OEW)',
        'mzfw' => 'Max. Leertankgewicht (MZFW)',
        'mtow' => 'Max. Startgewicht (MTOW)',
        'mlw'  => 'Max. Landegewicht (MLW)',
    ],
    'status' => [
        'active'      => 'Aktiv',
        'maintenance' => 'Instandhaltung',
        'stored'      => 'Gelagert',
        'retired'     => 'Außer Dienst',
        'scrapped'    => 'Verschrottet',
        'written'     => 'Abgeschrieben',
    ],
    'state' => [
        'parked' => 'Am Boden',
        'in_use' => 'In Benutzung',
        'in_air' => 'In der Luft',
    ],
    'airframe_source' => [
        'internal' => 'Benutzerdefiniert',
    ],
    'held_by_holder'      => 'Dieses Flugzeug ist durch :holder reserviert',
    'held_by_another'     => 'Dieses Flugzeug ist anderweitig reserviert',
    'release_hold_denied' => 'Nur der Super-Admin kann die Reservierung eines Flugzeugs aufheben.',
];
