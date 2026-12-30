<?php

declare(strict_types=1);

return [
    // Admin OAuth client resource
    'client'                  => 'OAuth-Client',
    'clients'                 => 'OAuth-Clients',
    'client_name'             => 'Name',
    'client_type'             => 'Client-Typ',
    'client_type_hint'        => 'Authorization Code ist für Drittanbieter-Apps mit Secret; PKCE ist für öffentliche Apps (Mobil/SPA) ohne Secret; Client Credentials dient dem Zugriff von Maschine zu Maschine.',
    'type_authorization_code' => 'Authorization Code (vertraulich)',
    'type_pkce'               => 'Authorization Code + PKCE (öffentlich)',
    'type_client_credentials' => 'Client Credentials (Maschine zu Maschine)',
    'redirect_uris'           => 'Redirect-URIs',
    'redirect_uris_hint'      => 'Wohin Benutzer nach der Autorisierung zurückgeleitet werden. Drücke Enter, um jede URI hinzuzufügen.',
    'grant_types'             => 'Grant-Typen',
    'confidential'            => 'Vertraulich',
    'public_pkce'             => 'Öffentlich (PKCE)',
    'revoked'                 => 'Widerrufen',
    'revoked_hint'            => 'Widerrufene Clients können nicht mehr zum Abrufen oder Verwenden von Tokens genutzt werden.',
    'rotate_secret'           => 'Secret rotieren',
    'rotate_secret_confirm'   => 'Dadurch wird ein neues Secret erzeugt und das aktuelle sofort ungültig. Jede Anwendung, die das alte Secret verwendet, funktioniert erst wieder nach der Aktualisierung.',
    'secret_created_title'    => 'Client-Secret — jetzt kopieren',
    'secret_rotated_title'    => 'Neues Client-Secret — jetzt kopieren',
    'secret_created_body'     => 'Client-ID: :id — Secret: :secret. Dieses Secret wird gehasht gespeichert und nicht erneut angezeigt.',

    // User Connections UI
    'connections'                 => 'Verbindungen',
    'connections_intro'           => 'Verwalte die Anwendungen und Tokens, die in deinem Namen auf die API zugreifen können.',
    'authorized_apps'             => 'Autorisierte Anwendungen',
    'authorize_request'           => ':client bittet um Zugriff auf dein Konto.',
    'no_authorized_apps'          => 'Du hast keine Anwendungen autorisiert.',
    'revoke'                      => 'Widerrufen',
    'confirm_revoke_token'        => 'Dieses Token widerrufen?',
    'confirm_revoke_connection'   => 'Diese Anwendung widerrufen?',
    'scopes'                      => 'Berechtigungen',
    'personal_access_tokens'      => 'Persönliche Zugriffstokens',
    'personal_access_tokens_hint' => 'Erstelle ein Token, um die API in deinen eigenen Skripten oder deinem ACARS-Client zu nutzen. Wähle nur die Berechtigungen, die du brauchst.',
    'create_token'                => 'Token erstellen',
    'token_name'                  => 'Token-Name',
    'no_tokens'                   => 'Du hast noch keine persönlichen Zugriffstokens erstellt.',
    'token_created_title'         => 'Dein neues persönliches Zugriffstoken',
    'token_created_body'          => 'Kopiere es jetzt — es wird nicht erneut angezeigt.',
    'created'                     => 'Erstellt',
    'expires'                     => 'Läuft ab',
    'select_scopes'               => 'Berechtigungen auswählen',

    // Device code sign-in
    'device_title'          => 'Bei einer App anmelden',
    'device_intro'          => 'Gib den Code ein, den deine App anzeigt.',
    'device_code_invalid'   => 'Dieser Code ist falsch oder abgelaufen. Starte die Anmeldung in deiner App neu.',
    'device_compare'        => 'Prüfe, ob dieser Code mit dem Code in :client übereinstimmt. Bestätige nur, wenn du diese Anmeldung selbst gestartet hast.',
    'device_approved_title' => 'Zugriff erlaubt',
    'device_denied_title'   => 'Zugriff abgelehnt',
    'device_return'         => 'Du kannst zu deiner App zurückkehren.',

    // Legacy api key section
    'legacy_key_deprecated' => 'Der API Key wird durch persönliche Zugriffstokens mit Berechtigungen ersetzt. Erstelle besser oben ein persönliches Zugriffstoken.',
    'scope'                 => [
        'all'            => 'Vollzugriff auf die gesamte API',
        'airlines_read'  => 'Airlines lesen',
        'airports_read'  => 'Flughäfen lesen',
        'assets_read'    => 'Private Assets lesen (Sounds, Paintkits und Ähnliches)',
        'fleet_read'     => 'Flotte und Flugzeuge lesen',
        'flights_read'   => 'Flüge, Flugpläne und Briefings lesen',
        'pireps_read'    => 'Deine PIREPs und deren Details lesen',
        'pireps_write'   => 'PIREPs einreichen und aktualisieren und ACARS-Daten senden',
        'user_read'      => 'Dein Profil, deine Flotte und PIREPs lesen',
        'bids_write'     => 'Flugbuchungen erstellen und entfernen',
        'settings_write' => 'Deine Kontoeinstellungen aktualisieren',
    ],
];
