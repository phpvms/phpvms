<?php

declare(strict_types=1);

return [
    'severity' => [
        'info'     => 'Bilgi',
        'light'    => 'Hafif',
        'moderate' => 'Orta',
        'severe'   => 'Şiddetli',
    ],
    'role' => [
        'departure' => 'Kalkış',
        'arrival'   => 'Varış',
        'alternate' => 'Yedek',
    ],
    'kind' => [
        'station' => 'İstasyon',
        'route'   => 'Rota',
        'fix'     => 'Fix',
        'phase'   => 'Faz',
        'notice'  => 'Bildirim',
    ],
    'phase' => [
        'top_of_climb'   => 'Tırmanış sonu (TOC)',
        'top_of_descent' => 'Alçalma başlangıcı (TOD)',
    ],
    'step_climb' => 'FL:level seviyesine step climb',
];
