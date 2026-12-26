<?php

declare(strict_types=1);

// Activity feed verb phrases; the entry's target follows (App\Features\ActivityFeed\Queries\Feed).
return [
    'prefiled'       => 'PIREP precompilato',
    'started'        => 'iniziato',
    'arrived'        => 'completato',
    'bid'            => 'prenotato',
    'award'          => 'ottenuto',
    'tour_started'   => 'tour iniziato',
    'tour_completed' => 'tour completato',
    'joined'         => 'iscritto',

    'activity'  => 'Attività',
    'permalink' => 'Link permanente',
    'previous'  => 'Precedente',
    'next'      => 'Successivo',
    'time_ago'  => [
        'now'     => 'proprio ora',
        'minutes' => ':count min fa',
        'hours'   => ':count h fa',
        'days'    => ':count g fa',
        'months'  => ':count mesi fa',
        'years'   => ':count anni fa',
    ],
];
