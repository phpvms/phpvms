<?php

declare(strict_types=1);

return [
    'registration' => 'Registration',
    'last_landing' => 'Last landing',
    'hex_code'     => 'Hex code',
    'use_subfleet' => 'Use subfleet',
    'duplicate'    => 'Duplicate',
    'duplicated'   => 'Aircraft duplicated',
    'generate'     => [
        'registration' => 'Generate a registration',
        'selcal'       => 'Generate a SELCAL',
        'fin'          => 'Generate a FIN',
        'hex_code'     => 'Generate a hex code',
    ],
    'icao'          => 'ICAO',
    'held_by'       => 'Held by',
    'available'     => 'Available',
    'no_expiry'     => 'No expiry',
    'hold_note'     => 'For :pilot · until :until',
    'release_hold'  => 'Release hold',
    'hold_released' => 'Hold released',
    // Shown when a unique value belongs to a soft-deleted aircraft
    'taken_by_deleted' => 'Already used by the deleted aircraft ":aircraft". To restore or permanently delete it, open the subfleet ":subfleet" and set the "Deleted records" filter.',
    // Shown when a subfleet moves to an airline that has one of its FINs
    'fins_taken' => 'This airline already has aircraft with these FINs: :fins',
    'hold_label' => [
        'bid'   => 'Bid: :flight (:pilot)',
        'ofp'   => 'Flight plan: :flight (:pilot)',
        'pirep' => 'PIREP: :flight (:pilot)',
        'tour'  => 'Tour: :name (:pilot)',
    ],
    'weights' => [
        'dow'  => 'Dry Weight (DOW/OEW)',
        'mzfw' => 'Max Zero Fuel Weight (MZFW)',
        'mtow' => 'Max Takeoff Weight (MTOW)',
        'mlw'  => 'Max Landing Weight (MLW)',
    ],
    'status' => [
        'active'      => 'Active',
        'maintenance' => 'Maintenance',
        'stored'      => 'Stored',
        'retired'     => 'Retired',
        'scrapped'    => 'Scrapped',
        'written'     => 'Written Off',
    ],
    'state' => [
        'parked' => 'On Ground',
        'in_use' => 'In Use',
        'in_air' => 'In Air',
    ],
    'airframe_source' => [
        'internal' => 'Custom',
    ],
    'held_by_holder'      => 'This aircraft is held by :holder',
    'held_by_another'     => 'This aircraft is held by another holder',
    'release_hold_denied' => 'Only the super admin can release an aircraft hold.',
];
