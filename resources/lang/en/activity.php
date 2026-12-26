<?php

declare(strict_types=1);

// Activity feed verb phrases; the entry's target follows (App\Features\ActivityFeed\Queries\Feed).
return [
    'prefiled'       => 'prefiled',
    'started'        => 'started',
    'arrived'        => 'completed',
    'bid'            => 'reserved',
    'award'          => 'earned',
    'tour_started'   => 'started tour',
    'tour_completed' => 'finished tour',
    'joined'         => 'joined',

    'activity'  => 'Activity',
    'permalink' => 'Permalink',
    'previous'  => 'Previous',
    'next'      => 'Next',
    'time_ago'  => [
        'now'     => 'just now',
        'minutes' => ':countm ago',
        'hours'   => ':counth ago',
        'days'    => ':countd ago',
        'months'  => ':countmo ago',
        'years'   => ':county ago',
    ],
];
