<?php

declare(strict_types=1);

// Activity feed verb phrases; the entry's target follows (App\Features\ActivityFeed\Queries\Feed).
return [
    'prefiled'       => 'prearchivado',
    'started'        => 'iniciado',
    'arrived'        => 'completado',
    'bid'            => 'reservado',
    'award'          => 'obtenido',
    'tour_started'   => 'comenzó el tour',
    'tour_completed' => 'terminó el tour',
    'joined'         => 'se unió',

    'activity'  => 'Actividad',
    'permalink' => 'Enlace permanente',
    'previous'  => 'Anterior',
    'next'      => 'Siguiente',
    'time_ago'  => [
        'now'     => 'ahora mismo',
        'minutes' => 'hace :count min',
        'hours'   => 'hace :count h',
        'days'    => 'hace :count d',
        'months'  => 'hace :count meses',
        'years'   => 'hace :count años',
    ],
];
