<?php

declare(strict_types=1);

return [
    'severity' => [
        'info'     => 'Info',
        'light'    => 'Faible',
        'moderate' => 'Modéré',
        'severe'   => 'Sévère',
    ],
    'role' => [
        'departure' => 'Départ',
        'arrival'   => 'Arrivée',
        'alternate' => 'Dégagement',
    ],
    'kind' => [
        'station' => 'Station',
        'route'   => 'Route',
        'fix'     => 'Point de route',
        'phase'   => 'Phase',
        'notice'  => 'Avis',
    ],
    'phase' => [
        'top_of_climb'   => 'Fin de montée (TOC)',
        'top_of_descent' => 'Début de descente (TOD)',
    ],
    'step_climb' => 'Montée par palier au FL:level',
];
