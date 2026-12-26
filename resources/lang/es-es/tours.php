<?php

declare(strict_types=1);

return [
    'none_published' => 'Todavía no se ha publicado ningún tour.',
    'in_progress'    => 'En curso · :completed de :total etapas',
    'completed'      => 'Completado',
    'flown'          => 'Volado',
    'cancel_failed'  => 'No se ha podido cancelar el tour. Inténtalo de nuevo.',
    'errors'         => [
        'no_legs'         => 'Este tour no tiene etapas y no se puede reservar.',
        'missing_leg'     => 'A este tour le falta la etapa :leg y no se puede reservar.',
        'duplicate_leg'   => 'Este tour tiene más de una etapa :leg y no se puede reservar.',
        'select_aircraft' => 'Selecciona una aeronave apta antes de empezar este tour.',
        'leg_flown'       => 'Ya has volado esta etapa del tour.',
    ],
];
