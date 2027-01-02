<?php

declare(strict_types=1);

return [
    'none_published' => 'No tours have been published yet.',
    'in_progress'    => 'In progress · :completed of :total legs',
    'completed'      => 'Completed',
    'flown'          => 'Flown',
    'cancel_failed'  => 'The tour could not be cancelled. Try again.',
    'errors'         => [
        'no_legs'                   => 'This tour has no legs and cannot be bid.',
        'missing_leg'               => 'This tour is missing leg :leg and cannot be bid.',
        'duplicate_leg'             => 'This tour has more than one leg :leg and cannot be bid.',
        'select_aircraft'           => 'Select an eligible aircraft before starting this tour.',
        'leg_flown'                 => 'You have already flown this leg of the tour.',
        'aircraft_not_on_leg'       => 'Aircraft :aircraft is not allowed on leg :leg of this tour. Choose an aircraft that is allowed on every leg still to fly.',
        'aircraft_not_on_leg_start' => 'Aircraft :aircraft is not allowed on leg :leg of this tour. Choose an aircraft that is allowed on every leg, or start the tour without an aircraft.',
    ],
];
