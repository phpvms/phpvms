<?php

declare(strict_types=1);

return [
    'none_published' => 'Nenhum tour foi publicado ainda.',
    'in_progress'    => 'Em andamento · :completed de :total pernas',
    'completed'      => 'Concluído',
    'flown'          => 'Voada',
    'cancel_failed'  => 'Não foi possível cancelar o tour. Tente novamente.',
    'errors'         => [
        'no_legs'         => 'Este tour não tem pernas e não pode ser reservado.',
        'missing_leg'     => 'Falta a perna :leg neste tour, por isso ele não pode ser reservado.',
        'duplicate_leg'   => 'Este tour tem mais de uma perna :leg e não pode ser reservado.',
        'select_aircraft' => 'Selecione uma aeronave elegível antes de iniciar este tour.',
        'leg_flown'       => 'Você já voou esta perna do tour.',
    ],
];
