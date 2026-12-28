<?php

declare(strict_types=1);

// Activity feed verb phrases; the entry's target follows (App\Features\ActivityFeed\Queries\Feed).
return [
    'prefiled'       => 'meldete an',
    'started'        => 'startete',
    'arrived'        => 'beendete',
    'bid'            => 'buchte',
    'award'          => 'erhielt',
    'tour_started'   => 'begann die Tour',
    'tour_completed' => 'beendete die Tour',
    'joined'         => 'ist beigetreten',

    'activity'  => 'Aktivität',
    'permalink' => 'Permalink',
    'previous'  => 'Zurück',
    'next'      => 'Weiter',
    'time_ago'  => [
        'now'     => 'gerade eben',
        'minutes' => 'vor :count Min.',
        'hours'   => 'vor :count Std.',
        'days'    => 'vor :count T.',
        'months'  => 'vor :count Mon.',
        'years'   => 'vor :count J.',
    ],
];
