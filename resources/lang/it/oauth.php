<?php

declare(strict_types=1);

return [
    // Admin OAuth client resource
    'client'                  => 'Client OAuth',
    'clients'                 => 'Client OAuth',
    'client_name'             => 'Nome',
    'client_type'             => 'Tipo di client',
    'client_type_hint'        => "Authorization Code è per le app di terze parti con un segreto; PKCE è per le app pubbliche (mobile/SPA) senza segreto; Client Credentials è per l'accesso machine-to-machine.",
    'type_authorization_code' => 'Authorization Code (confidenziale)',
    'type_pkce'               => 'Authorization Code + PKCE (pubblico)',
    'type_client_credentials' => 'Client Credentials (machine-to-machine)',
    'redirect_uris'           => 'URI di reindirizzamento',
    'redirect_uris_hint'      => "Dove gli utenti vengono rimandati dopo l'autorizzazione. Premi Invio per aggiungere ogni URI.",
    'grant_types'             => 'Tipi di grant',
    'confidential'            => 'Confidenziale',
    'public_pkce'             => 'Pubblico (PKCE)',
    'revoked'                 => 'Revocato',
    'revoked_hint'            => 'I client revocati non possono più essere usati per ottenere o usare token.',
    'rotate_secret'           => 'Ruota segreto',
    'rotate_secret_confirm'   => 'Questa operazione genera un nuovo segreto e invalida subito quello attuale. Le applicazioni che usano il vecchio segreto smetteranno di funzionare finché non vengono aggiornate.',
    'secret_created_title'    => 'Segreto del client: copialo ora',
    'secret_rotated_title'    => 'Nuovo segreto del client: copialo ora',
    'secret_created_body'     => 'ID client: :id — Segreto: :secret. Il segreto viene salvato in forma di hash e non sarà più mostrato.',

    // User Connections UI
    'connections'                 => 'Connessioni',
    'connections_intro'           => "Gestisci le applicazioni e i token che possono accedere all'API per tuo conto.",
    'authorized_apps'             => 'Applicazioni autorizzate',
    'authorize_request'           => ':client chiede il permesso di accedere al tuo account.',
    'no_authorized_apps'          => 'Non hai autorizzato nessuna applicazione.',
    'revoke'                      => 'Revoca',
    'confirm_revoke_token'        => 'Revocare questo token?',
    'confirm_revoke_connection'   => 'Revocare questa applicazione?',
    'scopes'                      => 'Ambiti',
    'personal_access_tokens'      => 'Token di accesso personale',
    'personal_access_tokens_hint' => "Crea un token per usare l'API dai tuoi script o dal client ACARS. Scegli solo gli ambiti che ti servono.",
    'create_token'                => 'Crea token',
    'token_name'                  => 'Nome del token',
    'no_tokens'                   => 'Non hai creato nessun token di accesso personale.',
    'token_created_title'         => 'Il tuo nuovo token di accesso personale',
    'token_created_body'          => 'Copialo ora: non sarà più mostrato.',
    'created'                     => 'Creato',
    'expires'                     => 'Scade',
    'select_scopes'               => 'Seleziona ambiti',

    // Device code sign-in
    'device_title'          => "Accedi a un'app",
    'device_intro'          => 'Inserisci il codice mostrato dalla tua app.',
    'device_code_invalid'   => "Questo codice è errato o scaduto. Avvia di nuovo l'accesso dalla tua app.",
    'device_compare'        => "Controlla che questo codice sia uguale a quello mostrato in :client. Conferma solo se hai avviato tu l'accesso.",
    'device_approved_title' => 'Accesso consentito',
    'device_denied_title'   => 'Accesso negato',
    'device_return'         => 'Puoi tornare alla tua app.',

    // Legacy api key section
    'legacy_key_deprecated' => 'La chiave API sta per essere sostituita da token di accesso personale con ambiti. Preferisci creare un token di accesso personale qui sopra.',
    'scope'                 => [
        'all'            => "Accesso completo a tutta l'API",
        'airlines_read'  => 'Lettura delle compagnie aeree',
        'airports_read'  => 'Lettura degli aeroporti',
        'assets_read'    => 'Lettura degli asset privati (suoni, paintkit e simili)',
        'fleet_read'     => 'Lettura di flotta e aeromobili',
        'flights_read'   => 'Lettura di voli, orari e briefing',
        'pireps_read'    => 'Lettura dei tuoi PIREP e dei loro dettagli',
        'pireps_write'   => 'Inserimento e aggiornamento dei PIREP e invio dei dati ACARS',
        'user_read'      => 'Lettura del tuo profilo, della flotta e dei PIREP',
        'bids_write'     => 'Creazione e rimozione delle prenotazioni di voli',
        'settings_write' => 'Aggiornamento delle impostazioni del tuo account',
    ],
];
