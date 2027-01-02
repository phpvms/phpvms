<?php

declare(strict_types=1);

return [
    'registration' => 'Matrícula',
    'last_landing' => 'Último pouso',
    'hex_code'     => 'Código hex',
    'use_subfleet' => 'Usar subfrota',
    'duplicate'    => 'Duplicar',
    'duplicated'   => 'Aeronave duplicada',
    'generate'     => [
        'registration' => 'Gerar uma matrícula',
        'selcal'       => 'Gerar um SELCAL',
        'fin'          => 'Gerar um FIN',
        'hex_code'     => 'Gerar um código hex',
    ],
    'icao'          => 'ICAO',
    'held_by'       => 'Bloqueada por',
    'available'     => 'Disponível',
    'no_expiry'     => 'Sem validade',
    'hold_note'     => 'Para :pilot · até :until',
    'release_hold'  => 'Liberar bloqueio',
    'hold_released' => 'Bloqueio liberado',
    // Shown when a unique value belongs to a soft-deleted aircraft
    'taken_by_deleted' => 'Já utilizado pela aeronave excluída ":aircraft". Para restaurá-la ou excluí-la permanentemente, abra a subfrota ":subfleet" e defina o filtro "Registros excluídos".',
    // Shown when a subfleet moves to an airline that has one of its FINs
    'fins_taken' => 'Esta companhia aérea já tem aeronaves com estes FINs: :fins',
    'hold_label' => [
        'bid'   => 'Reserva: :flight (:pilot)',
        'ofp'   => 'Plano de voo: :flight (:pilot)',
        'pirep' => 'PIREP: :flight (:pilot)',
        'tour'  => 'Tour: :name (:pilot)',
    ],
    'weights' => [
        'dow'  => 'Peso seco (DOW/OEW)',
        'mzfw' => 'Peso máximo zero combustível (MZFW)',
        'mtow' => 'Peso máximo de decolagem (MTOW)',
        'mlw'  => 'Peso máximo de pouso (MLW)',
    ],
    'status' => [
        'active'      => 'Ativa',
        'maintenance' => 'Manutencao',
        'stored'      => 'Armazenada',
        'retired'     => 'Retirada',
        'scrapped'    => 'Sucateada',
        'written'     => 'Eliminada',
    ],
    'state' => [
        'parked' => 'No solo',
        'in_use' => 'Em uso',
        'in_air' => 'No ar',
    ],
    'airframe_source' => [
        'internal' => 'Personalizado',
    ],
    'held_by_holder'      => 'Esta aeronave está bloqueada por :holder',
    'held_by_another'     => 'Esta aeronave está bloqueada por outro detentor',
    'release_hold_denied' => 'Somente o super admin pode liberar o bloqueio de uma aeronave.',
];
