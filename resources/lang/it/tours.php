<?php

declare(strict_types=1);

return [
    'none_published' => 'Nessun tour ancora pubblicato.',
    'in_progress'    => 'In corso · :completed di :total leg',
    'completed'      => 'Completato',
    'flown'          => 'Volata',
    'cancel_failed'  => 'Impossibile annullare il tour. Riprova.',
    'errors'         => [
        'no_legs'         => 'Questo tour non ha leg e non può essere prenotato.',
        'missing_leg'     => 'A questo tour manca la leg :leg e non può essere prenotato.',
        'duplicate_leg'   => 'Questo tour ha più di una leg :leg e non può essere prenotato.',
        'select_aircraft' => 'Seleziona un aeromobile idoneo prima di iniziare questo tour.',
        'leg_flown'       => 'Hai già volato questa leg del tour.',
    ],
];
