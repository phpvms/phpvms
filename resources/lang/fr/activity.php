<?php

declare(strict_types=1);

// Activity feed verb phrases; the entry's target follows (App\Features\ActivityFeed\Queries\Feed).
return [
    'prefiled'       => 'a pré-déposé',
    'started'        => 'a commencé',
    'arrived'        => 'a terminé',
    'bid'            => 'a réservé',
    'award'          => 'a obtenu',
    'tour_started'   => 'a commencé le tour',
    'tour_completed' => 'a terminé le tour',
    'joined'         => 'a rejoint la compagnie',

    'activity'  => 'Activité',
    'permalink' => 'Lien permanent',
    'previous'  => 'Précédent',
    'next'      => 'Suivant',
    'time_ago'  => [
        'now'     => 'à l’instant',
        'minutes' => 'il y a :count min',
        'hours'   => 'il y a :count h',
        'days'    => 'il y a :count j',
        'months'  => 'il y a :count mois',
        'years'   => 'il y a :count an(s)',
    ],
];
