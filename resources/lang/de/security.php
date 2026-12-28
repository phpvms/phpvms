<?php

declare(strict_types=1);

/*
 * Two-factor authentication and passkeys: the sign-in pages and the profile's Security section.
 */
return [
    'title'             => 'Sicherheit',
    'description'       => 'Zwei-Faktor-Authentifizierung und Passkeys',
    'confirm_to_manage' => 'Bestätige dein Passwort, um deine Zwei-Faktor-Authentifizierung oder Passkeys zu ändern.',
    'manage'            => 'Verwalten',

    'two_factor' => [
        'title'               => 'Zwei-Faktor-Authentifizierung',
        'description'         => 'Bei jeder Anmeldung mit Passwort nach einem Code aus einer Authenticator-App fragen.',
        'on'                  => 'An',
        'off'                 => 'Aus',
        'enable'              => 'Aktivieren',
        'disable'             => 'Deaktivieren',
        'setup'               => 'Scanne diesen QR-Code mit deiner Authenticator-App oder gib den Einrichtungsschlüssel ein und tippe dann den angezeigten 6-stelligen Code ein.',
        'setup_key'           => 'Einrichtungsschlüssel',
        'code'                => 'Authentifizierungscode',
        'confirm'             => 'Bestätigen',
        'cancel'              => 'Abbrechen',
        'recovery_codes'      => 'Wiederherstellungscodes',
        'recovery_codes_help' => 'Bewahre diese Codes sicher auf. Jeder meldet dich einmal an, falls du deine Authenticator-App verlierst.',
        'regenerate'          => 'Neue Wiederherstellungscodes',
        'unavailable'         => 'Die Zwei-Faktor-Authentifizierung ist auf dieser Website nicht verfügbar.',
    ],

    'passkeys' => [
        'title'            => 'Passkeys',
        'description'      => 'Melde dich mit Fingerabdruck, Gesicht oder Geräte-PIN statt mit deinem Passwort an.',
        'sign_in'          => 'Mit einem Passkey anmelden',
        'name'             => 'Name des Passkeys',
        'name_placeholder' => 'z. B. MacBook, iPhone',
        'add'              => 'Passkey hinzufügen',
        'remove'           => 'Entfernen',
        'none'             => 'Noch keine Passkeys.',
        'added_on'         => 'Hinzugefügt am :date',
        'last_used'        => 'zuletzt verwendet :date',
        'failed'           => 'Der Passkey konnte nicht verwendet werden. Bitte versuche es erneut.',
        'unsupported'      => 'Dieser Browser unterstützt keine Passkeys.',
    ],

    'challenge' => [
        'title'             => 'Zwei-Faktor-Authentifizierung',
        'code_help'         => 'Gib den 6-stelligen Code aus deiner Authenticator-App ein.',
        'recovery_help'     => 'Gib einen deiner Wiederherstellungscodes ein.',
        'recovery_code'     => 'Wiederherstellungscode',
        'use_recovery_code' => 'Wiederherstellungscode verwenden',
        'use_code'          => 'Authentifizierungscode verwenden',
        'submit'            => 'Anmelden',
    ],

    'confirm_password' => [
        'title'        => 'Bestätige dein Passwort',
        'description'  => 'Dies ist ein geschützter Bereich. Bestätige dein Passwort, um fortzufahren.',
        'submit'       => 'Bestätigen',
        'with_passkey' => 'Mit einem Passkey bestätigen',
    ],

    // Keyed by the `status` Fortify and Passkeys flash after a form post.
    'status' => [
        'two-factor-authentication-enabled'   => 'Schließe unten die Einrichtung der Zwei-Faktor-Authentifizierung ab.',
        'two-factor-authentication-confirmed' => 'Die Zwei-Faktor-Authentifizierung ist aktiviert. Speichere deine Wiederherstellungscodes.',
        'two-factor-authentication-disabled'  => 'Die Zwei-Faktor-Authentifizierung ist deaktiviert.',
        'recovery-codes-generated'            => 'Neue Wiederherstellungscodes erstellt. Die alten funktionieren nicht mehr.',
        'passkey-added'                       => 'Passkey hinzugefügt.',
        'passkey-deleted'                     => 'Passkey entfernt.',
    ],
];
