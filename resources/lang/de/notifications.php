<?php

declare(strict_types=1);

return [
    'discord' => [
        /*
         * Broadcast announcements address a Discord channel rather than a
         * request, so these resolve against the application locale.
         */
        'fields' => [
            'dep_airport'  => 'Abflughafen',
            'arr_airport'  => 'Ankunftsflughafen',
            'equipment'    => 'Flugzeug',
            'flight_time'  => 'Flugzeit',
            'distance'     => 'Distanz',
            'landing_rate' => 'Landerate',
            'legs'         => 'Etappen',
        ],

        'pirep_filed'        => 'Flug :ident eingereicht',
        'pirep_filed_status' => 'Flug :ident :verb',
        'pirep_diverted'     => 'Flug :ident umgeleitet',

        'diverted' => [
            'pilot_in_command'   => 'Verantwortlicher Pilot: :pilot',
            'flight_no'          => 'Flug-Nr.',
            'orig'               => 'Start',
            'dest'               => 'Ziel',
            'equipment'          => 'Flugzeug',
            'diverted'           => 'Umgeleitet',
            'reason'             => 'Grund',
            'not_reported'       => 'Nicht gemeldet',
            'reason_crashed'     => 'Absturz nahe :airport',
            'reason_operational' => 'Betrieblich',
        ],
        'flight_by'             => 'Flug von :mention',
        'award_received'        => 'Auszeichnung :award erhalten',
        'awarded_to'            => 'Verliehen an :mention',
        'rank_changed'          => 'Rang geändert :rank',
        'rank_changed_for'      => 'Rang geändert für :mention',
        'news'                  => 'News: :subject',
        'read_more'             => 'Weiterlesen',
        'user_registered'       => 'Neuer Benutzer registriert: :ident',
        'tour_completed'        => 'Tour :tour abgeschlossen',
        'tour_completed_by'     => 'Geflogen von :mention',
        'monthly_finances'      => 'Finanzen für :month',
        'monthly_finances_line' => '**:airline** (:currency): Einnahmen :credits, Ausgaben :debits, Ergebnis **:net**',

        /*
         * Verbs completing "Flight <ident> ...", keyed by PirepPhase value.
         */
        'status' => [
            'INI' => 'wurde angelegt',
            'SCH' => 'ist geplant',
            'BST' => 'boardet',
            'RDT' => 'ist bereit zum Start',
            'PBT' => 'wird zurückgeschoben',
            'OFB' => 'ist abgeflogen',
            'DIR' => 'ist bereit zum Enteisen',
            'DIC' => 'wird enteist',
            'GRT' => 'kehrt am Boden zurück',
            'TXI' => 'rollt',
            'TOF' => 'ist gestartet',
            'ICL' => 'ist im Anfangssteigflug',
            'TKO' => 'ist unterwegs',
            'ENR' => 'ist unterwegs',
            'DV'  => 'wurde umgeleitet',
            'TEN' => 'ist im Anflug',
            'APR' => 'ist im Anflug',
            'FIN' => 'ist im Endanflug',
            'LDG' => 'landet',
            'LAN' => 'ist gelandet',
            'ONB' => 'ist angekommen',
            'ARR' => 'ist angekommen',
            'DX'  => 'wurde abgebrochen',
            'PSD' => 'ist angehalten',
            'EMG' => 'ist im Notsinkflug',
        ],
    ],
    'mail' => [
        'thanks'         => 'Danke,',
        'pirep_accepted' => [
            'title'   => 'PIREP angenommen!',
            'body'    => 'Dein PIREP wurde angenommen',
            'subject' => 'PIREP angenommen!',
        ],
        'pirep_rejected' => [
            'title'   => 'PIREP abgelehnt!',
            'body'    => 'Dein PIREP wurde abgelehnt',
            'subject' => 'PIREP abgelehnt!',
        ],
        'invite' => [
            'title'   => 'Du wurdest eingeladen, :app beizutreten!',
            'body'    => 'Über den folgenden Link kannst du ein Konto mit dieser E-Mail-Adresse registrieren.',
            'button'  => 'Jetzt registrieren',
            'subject' => 'Du wurdest eingeladen, :app beizutreten',
        ],
        'management'        => 'Leitung, :app',
        'new_login_details' => [
            'intro'          => 'Hier sind deine neuen Anmeldedaten für :app:',
            'do_not_share'   => 'Gib diese Informationen an niemanden weiter!',
            'email'          => 'E-Mail-Adresse:',
            'password'       => 'Temporäres Passwort:',
            'ready'          => 'Dein Konto ist jetzt einsatzbereit.',
            'reset_password' => 'Bitte setze bei der ersten Anmeldung dein Passwort zurück.',
            'button'         => 'Anmelden & Passwort zurücksetzen',
        ],
        'thanks_for_signing_up' => 'Danke für deine Registrierung, :name!',
        'user_pending'          => [
            'body'    => 'Du wirst benachrichtigt, sobald dein Konto genehmigt wurde!',
            'subject' => 'Deine Registrierung wird geprüft',
        ],
        'user_registered' => [
            'body'    => 'Dein Konto ist einsatzbereit.',
            'button'  => 'Jetzt dein Konto besuchen!',
            'subject' => 'Willkommen bei :app!',
        ],
        'user_rejected' => [
            'title'   => 'Hallo :name,',
            'body'    => 'Deine Registrierung bei unserer Airline wurde abgelehnt. Bei Fragen wende dich bitte an einen Administrator.',
            'subject' => 'Deine Registrierung wurde abgelehnt',
        ],
        'pilot_id_range' => [
            'title'    => 'Auslastung des Pilotenkennungsbereichs',
            'capacity' => 'Der konfigurierte Bereich für Pilotenkennungen (:start-:end) ist zu :percent% ausgelastet.',
            'in_use'   => ':taken von :total Pilotenkennungen sind belegt.',
            'subject'  => 'Pilotenkennungsbereich zu :percent% ausgelastet',
        ],
        'pirep_submitted' => [
            'title'   => 'Neuer PIREP eingereicht',
            'body'    => 'Ein neuer PIREP wurde von :pilot eingereicht',
            'subject' => 'Neuer PIREP eingereicht',
        ],
        'admin_user_registered' => [
            'title'   => 'Ein neuer Benutzer hat sich registriert!',
            'name'    => 'Name: :name!',
            'email'   => 'E-Mail: :email',
            'state'   => 'Status: :state',
            'subject' => 'Ein neuer Benutzer hat sich registriert',
        ],
        'admin_user_leave' => [
            'title'            => 'Ein Pilot ist im Urlaub',
            'pilot'            => 'Pilot: :pilot',
            'last_pirep'       => 'Letzter PIREP: :date',
            'no_pirep'         => 'Noch kein PIREP',
            'last_login'       => 'Letzte Anmeldung: :date',
            'never_signed_in'  => 'Noch nie angemeldet',
            'view_pilot'       => 'Pilot ansehen',
            'subject'          => 'Ein Pilot wurde als im Urlaub markiert',
            'returned_title'   => 'Ein Pilot ist aus dem Urlaub zurück',
            'returned_subject' => 'Ein Pilot ist aus dem Urlaub zurück',
        ],
    ],
    'email_failure' => [
        'title'          => 'E-Mail-Zustellung fehlgeschlagen',
        'body'           => 'E-Mail-Zustellung fehlgeschlagen: :error',
        'body_recipient' => 'E-Mail an :recipient fehlgeschlagen: :error',
    ],
    'journal_currency' => [
        'updated'      => 'Journalwährungen aktualisiert',
        'updated_body' => 'Journale und Buchungen sind jetzt in :currency.',
        'failed'       => 'Aktualisierung der Journalwährung fehlgeschlagen',
    ],
    'addons' => [
        'v7_skipped'      => 'phpvms-7-Module wurden übersprungen',
        'v7_skipped_body' => 'Diese Module benötigen eine 8.x-Version und werden nicht geladen: :modules. Ihre Dateien und Daten bleiben erhalten.',
        'disabled'        => 'Addon ":name" wurde deaktiviert',
        'disabled_body'   => ':source fehlgeschlagen: :error Behebe das Problem im Addon und aktiviere es dann wieder.',
    ],
    'pilot_id_range' => [
        'title' => 'Pilotenkennungsbereich zu :percent% ausgelastet',
        'body'  => ':taken von :total Pilotenkennungen sind belegt (Bereich :start-:end).',
    ],
];
