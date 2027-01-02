<?php

declare(strict_types=1);

return [
    'discord' => [
        /*
         * Broadcast announcements address a Discord channel rather than a
         * request, so these resolve against the application locale.
         */
        'fields' => [
            'dep_airport'  => 'Aerop. part.',
            'arr_airport'  => 'Aerop. arr.',
            'equipment'    => 'Aeromobile',
            'flight_time'  => 'Tempo di volo',
            'distance'     => 'Distanza',
            'landing_rate' => 'Tasso di atterraggio',
            'legs'         => 'Tappe',
        ],

        'pirep_filed'        => 'Volo :ident inserito',
        'pirep_filed_status' => 'Volo :ident :verb',
        'pirep_diverted'     => 'Volo :ident dirottato',

        'diverted' => [
            'pilot_in_command'   => 'Comandante: :pilot',
            'flight_no'          => 'Volo n.',
            'orig'               => 'Orig',
            'dest'               => 'Dest',
            'equipment'          => 'Aeromobile',
            'diverted'           => 'Dirottato',
            'reason'             => 'Motivo',
            'not_reported'       => 'Non comunicato',
            'reason_crashed'     => 'Incidente vicino a :airport',
            'reason_operational' => 'Operativo',
        ],
        'flight_by'             => 'Volo di :mention',
        'award_received'        => 'Ricevuto il premio :award',
        'awarded_to'            => 'Assegnato a :mention',
        'rank_changed'          => 'Nuovo grado: :rank',
        'rank_changed_for'      => 'Grado cambiato per :mention',
        'news'                  => 'Notizie: :subject',
        'read_more'             => 'Leggi di più',
        'user_registered'       => 'Nuovo utente registrato: :ident',
        'tour_completed'        => 'Tour :tour completato',
        'tour_completed_by'     => 'Volato da :mention',
        'monthly_finances'      => 'Finanze di :month',
        'monthly_finances_line' => '**:airline** (:currency): entrate :credits, spese :debits, risultato **:net**',

        /*
         * Verbs completing "Flight <ident> ...", keyed by PirepPhase value.
         */
        'status' => [
            'INI' => 'è inizializzato',
            'SCH' => 'è programmato',
            'BST' => 'è in imbarco',
            'RDT' => 'è pronto alla messa in moto',
            'PBT' => 'è in pushback',
            'OFB' => 'è partito',
            'DIR' => 'è pronto per il de-icing',
            'DIC' => 'è in de-icing',
            'GRT' => 'sta rientrando a terra',
            'TXI' => 'è in rullaggio',
            'TOF' => 'è decollato',
            'ICL' => 'è in salita iniziale',
            'TKO' => 'è in rotta',
            'ENR' => 'è in rotta',
            'DV'  => 'è stato dirottato',
            'TEN' => 'è in avvicinamento',
            'APR' => 'è in avvicinamento',
            'FIN' => 'è in avvicinamento finale',
            'LDG' => 'sta atterrando',
            'LAN' => 'è atterrato',
            'ONB' => 'è arrivato',
            'ARR' => 'è arrivato',
            'DX'  => 'è stato cancellato',
            'PSD' => 'è in pausa',
            'EMG' => 'è in discesa di emergenza',
        ],
    ],
    'mail' => [
        'thanks'         => 'Grazie,',
        'pirep_accepted' => [
            'title'   => 'PIREP accettato!',
            'body'    => 'Il tuo PIREP è stato accettato',
            'subject' => 'PIREP accettato!',
        ],
        'pirep_rejected' => [
            'title'   => 'PIREP rifiutato!',
            'body'    => 'Il tuo PIREP è stato rifiutato',
            'subject' => 'PIREP rifiutato!',
        ],
        'invite' => [
            'title'   => 'Sei stato invitato a unirti a :app!',
            'body'    => 'Puoi usare il link qui sotto per registrare un account con questo indirizzo email.',
            'button'  => 'Registrati ora',
            'subject' => 'Sei stato invitato a unirti a :app',
        ],
        'management'        => 'Direzione, :app',
        'new_login_details' => [
            'intro'          => 'Ecco i tuoi nuovi dati di accesso a :app:',
            'do_not_share'   => 'Non condividere queste informazioni con nessuno!',
            'email'          => 'Indirizzo email:',
            'password'       => 'Password temporanea:',
            'ready'          => "Il tuo account è pronto per l'uso.",
            'reset_password' => 'Al primo accesso, reimposta la password.',
            'button'         => 'Accedi e reimposta password',
        ],
        'thanks_for_signing_up' => 'Grazie per esserti iscritto, :name!',
        'user_pending'          => [
            'body'    => 'Riceverai una notifica non appena il tuo account sarà approvato!',
            'subject' => 'La tua registrazione è in attesa',
        ],
        'user_registered' => [
            'body'    => "Il tuo account è pronto per l'uso.",
            'button'  => 'Visita subito il tuo account!',
            'subject' => 'Benvenuto in :app!',
        ],
        'user_rejected' => [
            'title'   => 'Ciao :name,',
            'body'    => 'La tua registrazione alla nostra compagnia è stata rifiutata. Per qualsiasi domanda, contatta un amministratore.',
            'subject' => 'La tua registrazione è stata rifiutata',
        ],
        'pilot_id_range' => [
            'title'    => "Utilizzo dell'intervallo di Pilot ID",
            'capacity' => "L'intervallo di Pilot ID configurato (:start-:end) è al :percent% della capacità.",
            'in_use'   => ':taken di :total Pilot ID sono in uso.',
            'subject'  => "Utilizzo dell'intervallo di Pilot ID al :percent%",
        ],
        'pirep_submitted' => [
            'title'   => 'Nuovo PIREP inviato',
            'body'    => 'È stato inviato un nuovo PIREP da :pilot',
            'subject' => 'Nuovo PIREP inviato',
        ],
        'admin_user_registered' => [
            'title'   => 'Si è iscritto un nuovo utente!',
            'name'    => 'Nome: :name!',
            'email'   => 'Email: :email',
            'state'   => 'Stato: :state',
            'subject' => 'Un nuovo utente si è registrato',
        ],
        'admin_user_leave' => [
            'title'            => 'Un pilota è in congedo',
            'pilot'            => 'Pilota: :pilot',
            'last_pirep'       => 'Ultimo PIREP: :date',
            'no_pirep'         => 'Ancora nessun PIREP',
            'last_login'       => 'Ultimo accesso: :date',
            'never_signed_in'  => 'Non ha mai effettuato l’accesso',
            'view_pilot'       => 'Visualizza pilota',
            'subject'          => 'Un pilota è stato segnato in congedo',
            'returned_title'   => 'Un pilota è tornato dal congedo',
            'returned_subject' => 'Un pilota è tornato dal congedo',
        ],
    ],
    'email_failure' => [
        'title'          => 'Invio email non riuscito',
        'body'           => 'Invio email non riuscito: :error',
        'body_recipient' => 'Email a :recipient non riuscita: :error',
    ],
    'journal_currency' => [
        'updated'      => 'Valute dei registri aggiornate',
        'updated_body' => 'Registri e transazioni ora sono in :currency.',
        'failed'       => 'Aggiornamento della valuta dei registri non riuscito',
    ],
    'addons' => [
        'v7_skipped'      => 'I moduli phpvms 7 sono stati saltati',
        'v7_skipped_body' => 'Questi moduli richiedono una versione 8.x e non vengono caricati: :modules. I loro file e dati vengono conservati.',
        'disabled'        => 'L\'addon ":name" è stato disattivato',
        'disabled_body'   => ":source non riuscito: :error Correggi l'addon, poi riattivalo.",
    ],
    'pilot_id_range' => [
        'title' => "Utilizzo dell'intervallo di Pilot ID al :percent%",
        'body'  => ':taken di :total Pilot ID sono in uso (intervallo :start-:end).',
    ],
];
