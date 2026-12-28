<?php

declare(strict_types=1);

/*
 * Two-factor authentication and passkeys: the sign-in pages and the profile's Security section.
 */
return [
    'title'             => 'Sicurezza',
    'description'       => 'Autenticazione a due fattori e passkey',
    'confirm_to_manage' => "Conferma la password per modificare l'autenticazione a due fattori o le passkey.",
    'manage'            => 'Gestisci',

    'two_factor' => [
        'title'               => 'Autenticazione a due fattori',
        'description'         => "Richiedi un codice da un'app di autenticazione ogni volta che accedi con la password.",
        'on'                  => 'Attiva',
        'off'                 => 'Disattivata',
        'enable'              => 'Attiva',
        'disable'             => 'Disattiva',
        'setup'               => 'Scansiona questo codice QR con la tua app di autenticazione, oppure inserisci la chiave di configurazione, poi digita il codice a 6 cifre visualizzato.',
        'setup_key'           => 'Chiave di configurazione',
        'code'                => 'Codice di autenticazione',
        'confirm'             => 'Conferma',
        'cancel'              => 'Annulla',
        'recovery_codes'      => 'Codici di recupero',
        'recovery_codes_help' => "Conserva questi codici in un posto sicuro. Ognuno ti consente di accedere una volta se perdi l'app di autenticazione.",
        'regenerate'          => 'Nuovi codici di recupero',
        'unavailable'         => "L'autenticazione a due fattori non è disponibile su questo sito.",
    ],

    'passkeys' => [
        'title'            => 'Passkey',
        'description'      => "Accedi con l'impronta digitale, il volto o il PIN del dispositivo al posto della password.",
        'sign_in'          => 'Accedi con una passkey',
        'name'             => 'Nome della passkey',
        'name_placeholder' => 'es. MacBook, iPhone',
        'add'              => 'Aggiungi passkey',
        'remove'           => 'Rimuovi',
        'none'             => 'Ancora nessuna passkey.',
        'added_on'         => 'Aggiunta il :date',
        'last_used'        => 'ultimo utilizzo :date',
        'failed'           => 'Impossibile usare la passkey. Riprova.',
        'unsupported'      => 'Questo browser non supporta le passkey.',
    ],

    'challenge' => [
        'title'             => 'Autenticazione a due fattori',
        'code_help'         => 'Inserisci il codice a 6 cifre della tua app di autenticazione.',
        'recovery_help'     => 'Inserisci uno dei tuoi codici di recupero.',
        'recovery_code'     => 'Codice di recupero',
        'use_recovery_code' => 'Usa un codice di recupero',
        'use_code'          => 'Usa un codice di autenticazione',
        'submit'            => 'Accedi',
    ],

    'confirm_password' => [
        'title'        => 'Conferma la password',
        'description'  => "Questa è un'area protetta. Conferma la password per continuare.",
        'submit'       => 'Conferma',
        'with_passkey' => 'Conferma con una passkey',
    ],

    // Keyed by the `status` Fortify and Passkeys flash after a form post.
    'status' => [
        'two-factor-authentication-enabled'   => "Completa qui sotto la configurazione dell'autenticazione a due fattori.",
        'two-factor-authentication-confirmed' => "L'autenticazione a due fattori è attiva. Salva i codici di recupero.",
        'two-factor-authentication-disabled'  => "L'autenticazione a due fattori è disattivata.",
        'recovery-codes-generated'            => 'Nuovi codici di recupero creati. Quelli vecchi non funzionano più.',
        'passkey-added'                       => 'Passkey aggiunta.',
        'passkey-deleted'                     => 'Passkey rimossa.',
    ],
];
