<?php

declare(strict_types=1);

return [
    // Admin OAuth client resource
    'client'                  => 'Client OAuth',
    'clients'                 => 'Clients OAuth',
    'client_name'             => 'Nom',
    'client_type'             => 'Type de client',
    'client_type_hint'        => 'Authorization Code est destiné aux applications tierces disposant d’un secret ; PKCE aux applications publiques (mobile/SPA) sans secret ; Client Credentials aux accès de machine à machine.',
    'type_authorization_code' => 'Authorization Code (confidentiel)',
    'type_pkce'               => 'Authorization Code + PKCE (public)',
    'type_client_credentials' => 'Client Credentials (machine à machine)',
    'redirect_uris'           => 'URI de redirection',
    'redirect_uris_hint'      => 'Adresses vers lesquelles les utilisateurs sont renvoyés après autorisation. Appuyez sur Entrée pour ajouter chaque URI.',
    'grant_types'             => 'Types d’autorisation',
    'confidential'            => 'Confidentiel',
    'public_pkce'             => 'Public (PKCE)',
    'revoked'                 => 'Révoqué',
    'revoked_hint'            => 'Les clients révoqués ne peuvent plus servir à obtenir ou utiliser des jetons.',
    'rotate_secret'           => 'Renouveler le secret',
    'rotate_secret_confirm'   => 'Cela génère un nouveau secret et invalide immédiatement l’actuel. Toute application utilisant l’ancien secret cessera de fonctionner jusqu’à sa mise à jour.',
    'secret_created_title'    => 'Secret client — copiez-le maintenant',
    'secret_rotated_title'    => 'Nouveau secret client — copiez-le maintenant',
    'secret_created_body'     => 'ID client : :id — Secret : :secret. Ce secret est stocké sous forme hachée et ne sera plus affiché.',

    // User Connections UI
    'connections'                 => 'Connexions',
    'connections_intro'           => 'Gérez les applications et les jetons qui peuvent accéder à l’API en votre nom.',
    'authorized_apps'             => 'Applications autorisées',
    'authorize_request'           => ':client demande l’autorisation d’accéder à votre compte.',
    'no_authorized_apps'          => 'Vous n’avez autorisé aucune application.',
    'revoke'                      => 'Révoquer',
    'confirm_revoke_token'        => 'Révoquer ce jeton ?',
    'confirm_revoke_connection'   => 'Révoquer cette application ?',
    'scopes'                      => 'Portées',
    'personal_access_tokens'      => 'Jetons d’accès personnels',
    'personal_access_tokens_hint' => 'Créez un jeton pour utiliser l’API depuis vos propres scripts ou votre client ACARS. Ne choisissez que les portées nécessaires.',
    'create_token'                => 'Créer un jeton',
    'token_name'                  => 'Nom du jeton',
    'no_tokens'                   => 'Vous n’avez créé aucun jeton d’accès personnel.',
    'token_created_title'         => 'Votre nouveau jeton d’accès personnel',
    'token_created_body'          => 'Copiez-le maintenant : il ne sera plus affiché.',
    'created'                     => 'Créé',
    'expires'                     => 'Expire',
    'select_scopes'               => 'Sélectionner les portées',

    // Device code sign-in
    'device_title'          => 'Se connecter à une application',
    'device_intro'          => 'Saisissez le code affiché par votre application.',
    'device_code_invalid'   => 'Ce code est incorrect ou a expiré. Recommencez la connexion dans votre application.',
    'device_compare'        => 'Vérifiez que ce code est identique à celui affiché dans :client. Confirmez uniquement si vous avez lancé cette connexion vous-même.',
    'device_approved_title' => 'Accès autorisé',
    'device_denied_title'   => 'Accès refusé',
    'device_return'         => 'Vous pouvez revenir à votre application.',

    // Legacy api key section
    'legacy_key_deprecated' => 'La clé d’API est remplacée par des jetons d’accès personnels à portées limitées. Préférez la création d’un jeton d’accès personnel ci-dessus.',
    'scope'                 => [
        'all'            => 'Accès complet à l’ensemble de l’API',
        'airlines_read'  => 'Lire les compagnies',
        'airports_read'  => 'Lire les aéroports',
        'assets_read'    => 'Lire les ressources privées (sons, livrées, etc.)',
        'fleet_read'     => 'Lire la flotte et les avions',
        'flights_read'   => 'Lire les vols, les horaires et les briefings',
        'pireps_read'    => 'Lire vos PIREPs et leurs détails',
        'pireps_write'   => 'Déposer et modifier des PIREPs, et envoyer des données ACARS',
        'user_read'      => 'Lire votre profil, votre flotte et vos PIREPs',
        'bids_write'     => 'Créer et supprimer des réservations de vol',
        'settings_write' => 'Modifier les paramètres de votre compte',
    ],
];
