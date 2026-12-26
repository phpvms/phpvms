<?php

declare(strict_types=1);

return [
    'none_published' => 'Henüz tur yayımlanmadı.',
    'in_progress'    => 'Devam ediyor · :completed / :total bacak',
    'completed'      => 'Tamamlandı',
    'flown'          => 'Uçuldu',
    'cancel_failed'  => 'Tur iptal edilemedi. Tekrar deneyin.',
    'errors'         => [
        'no_legs'         => 'Bu turun bacağı yok ve rezerve edilemez.',
        'missing_leg'     => 'Bu turda :leg numaralı bacak eksik ve rezerve edilemez.',
        'duplicate_leg'   => 'Bu turda :leg numaralı bacak birden fazla ve rezerve edilemez.',
        'select_aircraft' => 'Bu tura başlamadan önce uygun bir uçak seçin.',
        'leg_flown'       => 'Turun bu bacağını zaten uçtunuz.',
    ],
];
