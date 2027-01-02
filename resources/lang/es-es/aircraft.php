<?php

declare(strict_types=1);

return [
    'registration' => 'Matrícula',
    'last_landing' => 'Último aterrizaje',
    'hex_code'     => 'Código hexadecimal',
    'use_subfleet' => 'Usar subflota',
    'duplicate'    => 'Duplicar',
    'duplicated'   => 'Aeronave duplicada',
    'generate'     => [
        'registration' => 'Generar una matrícula',
        'selcal'       => 'Generar un SELCAL',
        'fin'          => 'Generar un FIN',
        'hex_code'     => 'Generar un código hexadecimal',
    ],
    'icao'          => 'ICAO',
    'held_by'       => 'Bloqueada por',
    'available'     => 'Disponible',
    'no_expiry'     => 'Sin caducidad',
    'hold_note'     => 'Para :pilot · hasta :until',
    'release_hold'  => 'Liberar bloqueo',
    'hold_released' => 'Bloqueo liberado',
    // Shown when a unique value belongs to a soft-deleted aircraft
    'taken_by_deleted' => 'Ya la usa la aeronave eliminada ":aircraft". Para restaurarla o eliminarla definitivamente, abre la subflota ":subfleet" y aplica el filtro "Registros eliminados".',
    // Shown when a subfleet moves to an airline that has one of its FINs
    'fins_taken' => 'Esta aerolínea ya tiene aeronaves con estos FIN: :fins',
    'hold_label' => [
        'bid'   => 'Reserva: :flight (:pilot)',
        'ofp'   => 'Plan de vuelo: :flight (:pilot)',
        'pirep' => 'PIREP: :flight (:pilot)',
        'tour'  => 'Tour: :name (:pilot)',
    ],
    'weights' => [
        'dow'  => 'Peso en seco (DOW/OEW)',
        'mzfw' => 'Peso máximo sin combustible (MZFW)',
        'mtow' => 'Peso máximo al despegue (MTOW)',
        'mlw'  => 'Peso máximo al aterrizaje (MLW)',
    ],
    'status' => [
        'active'      => 'Activo',
        'maintenance' => 'Mantenimiento',
        'stored'      => 'Guardado',
        'retired'     => 'Retirado',
        'scrapped'    => 'Desguazado',
        'written'     => 'Dado de baja',
    ],
    'state' => [
        'parked' => 'En tierra',
        'in_use' => 'En uso',
        'in_air' => 'En el aire',
    ],
    'airframe_source' => [
        'internal' => 'Personalizado',
    ],
    'held_by_holder'      => 'Esta aeronave está bloqueada por :holder',
    'held_by_another'     => 'Esta aeronave está bloqueada por otro titular',
    'release_hold_denied' => 'Solo el superadministrador puede liberar el bloqueo de una aeronave.',
];
