<?php

declare(strict_types=1);

// Activity feed verb phrases; the entry's target follows (App\Features\ActivityFeed\Queries\Feed).
return [
    'prefiled'       => 'pré-registrou',
    'started'        => 'iniciou',
    'arrived'        => 'concluiu',
    'bid'            => 'reservou',
    'award'          => 'conquistou',
    'tour_started'   => 'iniciou o tour',
    'tour_completed' => 'concluiu o tour',
    'joined'         => 'entrou',

    'activity'  => 'Atividade',
    'permalink' => 'Link permanente',
    'previous'  => 'Anterior',
    'next'      => 'Próximo',
    'time_ago'  => [
        'now'     => 'agora mesmo',
        'minutes' => 'há :count min',
        'hours'   => 'há :count h',
        'days'    => 'há :count d',
        'months'  => 'há :count mês(es)',
        'years'   => 'há :count ano(s)',
    ],
];
