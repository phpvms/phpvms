<?php

declare(strict_types=1);

/*
 * Two-factor authentication and passkeys: the sign-in pages and the profile's Security section.
 */
return [
    'title'             => 'Sécurité',
    'description'       => 'Authentification à deux facteurs et clés d’accès',
    'confirm_to_manage' => 'Confirmez votre mot de passe pour modifier l’authentification à deux facteurs ou les clés d’accès.',
    'manage'            => 'Gérer',

    'two_factor' => [
        'title'               => 'Authentification à deux facteurs',
        'description'         => 'Demander un code d’une application d’authentification à chaque connexion avec votre mot de passe.',
        'on'                  => 'Activée',
        'off'                 => 'Désactivée',
        'enable'              => 'Activer',
        'disable'             => 'Désactiver',
        'setup'               => 'Scannez ce code QR avec votre application d’authentification, ou saisissez la clé de configuration, puis tapez le code à 6 chiffres affiché.',
        'setup_key'           => 'Clé de configuration',
        'code'                => 'Code d’authentification',
        'confirm'             => 'Confirmer',
        'cancel'              => 'Annuler',
        'recovery_codes'      => 'Codes de récupération',
        'recovery_codes_help' => 'Conservez ces codes en lieu sûr. Chacun permet une seule connexion si vous perdez votre application d’authentification.',
        'regenerate'          => 'Nouveaux codes de récupération',
        'unavailable'         => 'L’authentification à deux facteurs n’est pas disponible sur ce site.',
    ],

    'passkeys' => [
        'title'            => 'Clés d’accès',
        'description'      => 'Connectez-vous avec votre empreinte digitale, votre visage ou le code de votre appareil au lieu de votre mot de passe.',
        'sign_in'          => 'Se connecter avec une clé d’accès',
        'name'             => 'Nom de la clé d’accès',
        'name_placeholder' => 'par ex. MacBook, iPhone',
        'add'              => 'Ajouter une clé d’accès',
        'remove'           => 'Retirer',
        'none'             => 'Aucune clé d’accès pour le moment.',
        'added_on'         => 'Ajoutée le :date',
        'last_used'        => 'dernière utilisation : :date',
        'failed'           => 'La clé d’accès n’a pas pu être utilisée. Veuillez réessayer.',
        'unsupported'      => 'Ce navigateur ne prend pas en charge les clés d’accès.',
    ],

    'challenge' => [
        'title'             => 'Authentification à deux facteurs',
        'code_help'         => 'Saisissez le code à 6 chiffres de votre application d’authentification.',
        'recovery_help'     => 'Saisissez l’un de vos codes de récupération.',
        'recovery_code'     => 'Code de récupération',
        'use_recovery_code' => 'Utiliser un code de récupération',
        'use_code'          => 'Utiliser un code d’authentification',
        'submit'            => 'Se connecter',
    ],

    'confirm_password' => [
        'title'        => 'Confirmez votre mot de passe',
        'description'  => 'Cette zone est sécurisée. Confirmez votre mot de passe pour continuer.',
        'submit'       => 'Confirmer',
        'with_passkey' => 'Confirmer avec une clé d’accès',
    ],

    // Keyed by the `status` Fortify and Passkeys flash after a form post.
    'status' => [
        'two-factor-authentication-enabled'   => 'Terminez la configuration de l’authentification à deux facteurs ci-dessous.',
        'two-factor-authentication-confirmed' => 'L’authentification à deux facteurs est activée. Enregistrez vos codes de récupération.',
        'two-factor-authentication-disabled'  => 'L’authentification à deux facteurs est désactivée.',
        'recovery-codes-generated'            => 'Nouveaux codes de récupération créés. Les anciens ne fonctionnent plus.',
        'passkey-added'                       => 'Clé d’accès ajoutée.',
        'passkey-deleted'                     => 'Clé d’accès retirée.',
    ],
];
