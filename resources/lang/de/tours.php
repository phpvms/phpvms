<?php

declare(strict_types=1);

return [
    'none_published' => 'Es wurden noch keine Touren veröffentlicht.',
    'in_progress'    => 'Läuft · :completed von :total Legs',
    'completed'      => 'Abgeschlossen',
    'flown'          => 'Geflogen',
    'cancel_failed'  => 'Die Tour konnte nicht abgebrochen werden. Versuche es erneut.',
    'errors'         => [
        'no_legs'         => 'Diese Tour hat keine Legs und kann nicht gebucht werden.',
        'missing_leg'     => 'Dieser Tour fehlt Leg :leg, sie kann nicht gebucht werden.',
        'duplicate_leg'   => 'Diese Tour hat mehr als ein Leg :leg und kann nicht gebucht werden.',
        'select_aircraft' => 'Wähle ein zulässiges Flugzeug, bevor du diese Tour beginnst.',
        'leg_flown'       => 'Du hast dieses Leg der Tour bereits geflogen.',
    ],
];
