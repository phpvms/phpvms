<?php

declare(strict_types=1);

// Activity feed verb phrases; the entry's target follows (App\Features\ActivityFeed\Queries\Feed).
return [
    'prefiled'       => 'ön rapor gönderdi',
    'started'        => 'başladı',
    'arrived'        => 'tamamladı',
    'bid'            => 'rezerve etti',
    'award'          => 'kazandı',
    'tour_started'   => 'tura başladı',
    'tour_completed' => 'turu bitirdi',
    'joined'         => 'katıldı',

    'activity'  => 'Etkinlik',
    'permalink' => 'Kalıcı Bağlantı',
    'previous'  => 'Önceki',
    'next'      => 'Sonraki',
    'time_ago'  => [
        'now'     => 'az önce',
        'minutes' => ':count dk önce',
        'hours'   => ':count sa önce',
        'days'    => ':count g önce',
        'months'  => ':count ay önce',
        'years'   => ':count yıl önce',
    ],
];
