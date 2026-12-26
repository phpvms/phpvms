<?php

declare(strict_types=1);

return [
    'none_published' => 'Aucun tour n’a encore été publié.',
    'in_progress'    => 'En cours · :completed étapes sur :total',
    'completed'      => 'Terminé',
    'flown'          => 'Effectuée',
    'cancel_failed'  => 'Impossible d’annuler le tour. Réessayez.',
    'errors'         => [
        'no_legs'         => 'Ce tour n’a aucune étape et ne peut pas être réservé.',
        'missing_leg'     => 'Il manque l’étape :leg à ce tour, qui ne peut pas être réservé.',
        'duplicate_leg'   => 'Ce tour comporte plusieurs étapes :leg et ne peut pas être réservé.',
        'select_aircraft' => 'Sélectionnez un avion éligible avant de commencer ce tour.',
        'leg_flown'       => 'Vous avez déjà effectué cette étape du tour.',
    ],
];
