<?php

declare(strict_types=1);

/*
 * Labels and descriptions of the core settings, by group and setting name.
 * See App\Support\Settings\SettingDefinition::label().
 */
return [
    'general' => [
        'site_name' => [
            'label'       => 'Nom du site',
            'description' => 'Le nom de la compagnie affiché dans l’administration et sur le site',
        ],
        'theme' => [
            'label'       => 'Thème actuel',
            'description' => 'Le thème actuellement actif',
        ],
        'start_date' => [
            'label'       => 'Date de début',
            'description' => 'La date de création de votre VA',
        ],
        'admin_email' => [
            'label'       => 'E-mail de l’administrateur',
            'description' => 'Adresse e-mail où sont envoyés les avis système, etc.',
        ],
        'check_prerelease_version' => [
            'label'       => 'Préversions dans la vérification de version',
            'description' => 'Inclure les versions bêta et autres préversions lors de la recherche d’une nouvelle version',
        ],
        'telemetry' => [
            'label'       => 'Envoyer la télémétrie à phpvms',
            'description' => 'Envoie la version de phpvms, la version de PHP ainsi que le type et la version de la base de données, avec un identifiant aléatoire, après une installation, après chaque mise à jour et environ deux fois par mois. Le nom de la compagnie, l’adresse web et l’e-mail ne sont pas envoyés.',
        ],
        'google_analytics_id' => [
            'label'       => 'ID de suivi Google Analytics',
            'description' => 'Saisissez votre ID de suivi Google Analytics',
        ],
        'record_user_ip' => [
            'label'       => 'Enregistrer l’adresse IP des utilisateurs',
            'description' => 'Enregistrer l’adresse IP de l’utilisateur à l’inscription et à la connexion',
        ],
        'invite_only_registrations' => [
            'label'       => 'Inscriptions sur invitation uniquement',
            'description' => 'Si cette case est cochée, seuls les utilisateurs disposant d’une invitation peuvent s’inscrire',
        ],
        'disable_registrations' => [
            'label'       => 'Désactiver les inscriptions',
            'description' => 'Si cette case est cochée, les inscriptions sont désactivées et seuls les administrateurs peuvent ajouter des pilotes',
        ],
        'auto_language_detection' => [
            'label'       => 'Détection automatique de la langue',
            'description' => 'Si cette case est cochée, la langue de l’application est déduite des préférences du navigateur',
        ],
    ],
    'authentication' => [
        'two_factor_enabled' => [
            'label'       => 'Authentification à deux facteurs',
            'description' => 'Permettre aux pilotes de protéger leur compte avec une application d’authentification et des codes de récupération. Si l’option est désactivée, personne ne peut l’activer, mais un code est toujours demandé aux pilotes qui l’utilisent déjà',
        ],
        'passkeys_enabled' => [
            'label'       => 'Clés d’accès',
            'description' => 'Permettre aux pilotes d’ajouter des clés d’accès et de se connecter avec. Nécessite HTTPS sur le domaine APP_URL',
        ],
    ],
    'captcha' => [
        'enabled' => [
            'label'       => 'hCaptcha activé',
            'description' => 'Indique si hCaptcha est activé',
        ],
        'site_key' => [
            'label'       => 'Clé de site hCaptcha',
            'description' => 'Votre clé de site hCaptcha',
        ],
        'secret_key' => [
            'label'       => 'Clé secrète hCaptcha',
            'description' => 'Votre clé secrète hCaptcha',
        ],
    ],
    'units' => [
        'currency' => [
            'label'       => 'Devise',
            'description' => 'La devise à utiliser',
        ],
        'distance' => [
            'label'       => 'Unités de distance',
            'description' => 'L’unité de distance pour l’affichage',
        ],
        'weight' => [
            'label'       => 'Unités de masse',
            'description' => 'L’unité de masse pour l’affichage',
        ],
        'speed' => [
            'label'       => 'Unités de vitesse',
            'description' => 'L’unité de vitesse pour l’affichage',
        ],
        'altitude' => [
            'label'       => 'Unités d’altitude',
            'description' => 'L’unité d’altitude pour l’affichage',
        ],
        'fuel' => [
            'label'       => 'Unités de carburant',
            'description' => 'L’unité de carburant pour l’affichage',
        ],
        'volume' => [
            'label'       => 'Unités de volume',
            'description' => 'L’unité de volume pour l’affichage',
        ],
        'temperature' => [
            'label'       => 'Unités de température',
            'description' => 'L’unité de température',
        ],
    ],
    'livemap' => [
        'live_time' => [
            'label'       => 'Durée d’affichage des vols terminés',
            'description' => 'Durée, en minutes, pendant laquelle un vol reste sur la carte après avoir cessé d’être en cours',
        ],
        'idle_time' => [
            'label'       => 'Durée d’affichage des vols immobiles',
            'description' => 'Durée, en minutes, pendant laquelle un vol immobile reste sur la carte. Concerne un vol en pause et un vol pré-déposé qui n’est pas encore parti',
        ],
        'center_coords' => [
            'label'       => 'Coordonnées du centre',
            'description' => 'Où centrer la carte ; au format LAT,LON',
        ],
        'default_zoom' => [
            'label'       => 'Zoom par défaut',
            'description' => 'Niveau de zoom initial de la carte',
        ],
        'update_interval' => [
            'label'       => 'Intervalle d’actualisation',
            'description' => 'Fréquence à laquelle la carte en direct actualise ses données',
        ],
    ],
    'map' => [
        'custom_style_api_key' => [
            'label'       => 'Clé d’API du style personnalisé',
            'description' => 'Clé d’API appliquée aux requêtes de tuiles de l’URL du style personnalisé, si elle en exige une',
        ],
    ],
    'airports' => [
        'auto_airport_lookup' => [
            'label'       => 'Recherche automatique d’aéroports',
            'description' => 'Si un aéroport n’est pas ajouté, essayer de le rechercher lors de l’ajout d’horaires',
        ],
        'allow_unadded_airports' => [
            'label'       => 'Autoriser les aéroports non ajoutés',
            'description' => 'Si un aéroport non ajouté est utilisé, il est recherché puis ajouté',
        ],
        'default_ground_handling_cost' => [
            'label'       => 'Coût d’assistance au sol par défaut',
            'description' => 'Si le coût d’assistance au sol d’un aéroport n’est pas renseigné, utiliser cette valeur par défaut',
        ],
        'default_jet_a_fuel_cost' => [
            'label'       => 'Coût du carburant Jet A par défaut',
            'description' => 'Si le coût du carburant Jet A d’un aéroport n’est pas renseigné, utiliser cette valeur par défaut',
        ],
        'default_100ll_fuel_cost' => [
            'label'       => 'Coût du carburant 100LL par défaut',
            'description' => 'Si le coût du carburant 100LL d’un aéroport n’est pas renseigné, utiliser cette valeur par défaut',
        ],
        'default_mogas_fuel_cost' => [
            'label'       => 'Coût du carburant MOGAS par défaut',
            'description' => 'Si le coût du carburant MOGAS d’un aéroport n’est pas renseigné, utiliser cette valeur par défaut',
        ],
    ],
    'bids' => [
        'disable_flight_on_bid' => [
            'label'       => 'Désactiver le vol lors d’une réservation',
            'description' => 'Lorsqu’un vol est réservé, personne d’autre ne peut le réserver',
        ],
        'allow_multiple_bids' => [
            'label'       => 'Autoriser plusieurs réservations',
            'description' => 'Indique si une personne peut réserver plusieurs vols',
        ],
        'expire_time' => [
            'label'       => 'Délai d’expiration',
            'description' => 'Nombre d’heures après lequel les réservations expirent',
        ],
    ],
    'tours' => [
        'max_in_progress' => [
            'label'       => 'Nombre maximal de tours en cours',
            'description' => 'Nombre de tours qu’un pilote peut avoir en cours simultanément. 0 pour illimité',
        ],
        'aircraft_hold_days' => [
            'label'       => 'Blocage de l’avion (jours)',
            'description' => 'Durée pendant laquelle un tour conserve son avion sans activité sur une étape. 0 pour ne jamais expirer',
        ],
    ],
    'activity_feed' => [
        'remove_cancelled_pirep_entries' => [
            'label'       => 'Retirer les vols annulés du fil',
            'description' => 'Lorsqu’un PIREP est annulé, retirer toutes ses entrées du fil d’activité',
        ],
        'public_permalinks' => [
            'label'       => 'Afficher le fil d’activité aux invités',
            'description' => 'Les invités peuvent voir l’activité des profils pilotes et ouvrir les liens des entrées. Les réservations ne sont jamais montrées aux invités',
        ],
        'guests_can_read_comments' => [
            'label'       => 'Afficher les commentaires des PIREPs aux invités',
            'description' => 'Les invités peuvent lire les commentaires d’un PIREP. Seuls les pilotes peuvent en publier',
        ],
        'inbox_prune_days' => [
            'label'       => 'Conserver les notifications lues (jours)',
            'description' => 'Les notifications lues par un pilote sont supprimées de sa boîte de réception après ce nombre de jours. Les non lues sont conservées. 0 conserve les notifications lues indéfiniment',
        ],
    ],
    'flights' => [
        'default_load_factor' => [
            'label'       => 'Coefficient de remplissage',
            'description' => 'Le coefficient de remplissage par défaut d’un vol, en pourcentage',
        ],
        'load_factor_variance' => [
            'label'       => 'Variation du coefficient de remplissage',
            'description' => 'De combien le coefficient de remplissage peut varier d’un vol à l’autre',
        ],
        'use_cargo_load_factor' => [
            'label'       => 'Coefficient de remplissage cargo distinct',
            'description' => 'Si cette option est activée, ces valeurs sont utilisées pour les tarifs cargo',
        ],
        'default_cargo_load_factor' => [
            'label'       => 'Coefficient de remplissage cargo',
            'description' => 'Le coefficient de remplissage cargo par défaut d’un vol, en pourcentage',
        ],
        'cargo_load_factor_variance' => [
            'label'       => 'Variation du coefficient de remplissage cargo',
            'description' => 'De combien le coefficient de remplissage cargo peut varier d’un vol à l’autre',
        ],
    ],
    'operations' => [
        'restrict_aircraft_to_rank' => [
            'label'       => 'Restreindre les avions aux grades',
            'description' => 'Avions limités au grade de l’utilisateur',
        ],
        'restrict_aircraft_to_typerating' => [
            'label'       => 'Restreindre les avions aux qualifications de type',
            'description' => 'Avions limités aux qualifications de type de l’utilisateur',
        ],
        'only_aircraft_at_dpt_airport' => [
            'label'       => 'Restreindre les avions à l’aéroport de départ',
            'description' => 'N’autoriser que les avions présents à l’aéroport de départ',
        ],
        'only_company_aircraft' => [
            'label'       => 'N’autoriser que les avions de la compagnie',
            'description' => 'Si aucune sous-flotte n’est affectée à un vol, seuls les avions de la compagnie sont utilisés',
        ],
        'block_aircraft' => [
            'label'       => 'Verrouiller les avions en cours d’utilisation',
            'description' => 'Si cette option est activée, un avion ne peut être que sur une seule réservation active, un seul OFP SimBrief et un seul vol/PIREP à la fois',
        ],
        'advanced_fuel' => [
            'label'       => 'Calculs de carburant avancés',
            'description' => 'Permet de prendre en compte le carburant restant dans les dépenses de carburant',
        ],
        'home_hubs_only' => [
            'label'       => 'Hubs comme aéroport d’attache',
            'description' => 'Les pilotes ne peuvent choisir que des hubs comme aéroport d’attache',
        ],
        'only_flights_from_current' => [
            'label'       => 'N’autoriser que les vols depuis la position actuelle',
            'description' => 'N’autoriser que les vols au départ de la position actuelle du pilote',
        ],
        'only_show_flights_from_current' => [
            'label'       => 'N’afficher que les vols depuis la position actuelle',
            'description' => 'N’afficher que les vols au départ de la position actuelle du pilote',
        ],
        'hide_flights_outside_days' => [
            'label'       => 'Masquer les vols hors de leurs jours',
            'description' => 'Masquer les vols qui ne sont pas assurés aujourd’hui (UTC) et bloquer leur réservation',
        ],
    ],
    'simbrief' => [
        'api_key' => [
            'label'       => 'Clé d’API SimBrief',
            'description' => 'Votre clé d’API SimBrief',
        ],
        'only_bids' => [
            'label'       => 'Uniquement pour les réservations',
            'description' => 'N’autoriser la création de briefings que pour les vols réservés',
        ],
        'expire_hours' => [
            'label'       => 'Expiration SimBrief',
            'description' => 'Nombre d’heures après lequel les briefings inutilisés sont supprimés',
        ],
        'noncharter_pax_weight' => [
            'label'       => 'Masse passager hors charter',
            'description' => 'Masse passager des vols hors charter, sans les bagages (lbs)',
        ],
        'noncharter_baggage_weight' => [
            'label'       => 'Masse bagages hors charter',
            'description' => 'Masse des bagages passagers des vols hors charter (lbs)',
        ],
        'charter_pax_weight' => [
            'label'       => 'Masse passager charter',
            'description' => 'Masse passager des vols charter, sans les bagages (lbs)',
        ],
        'charter_baggage_weight' => [
            'label'       => 'Masse bagages charter',
            'description' => 'Masse des bagages passagers des vols charter (lbs)',
        ],
        'callsign' => [
            'label'       => 'Utiliser le callsign ATC',
            'description' => 'Utiliser l’identifiant du pilote comme callsign ATC SimBrief',
        ],
        'name_private' => [
            'label'       => 'Nom anonymisé sur les OFP',
            'description' => 'Utiliser le nom anonymisé de l’utilisateur comme nom du commandant sur l’OFP SimBrief',
        ],
        'use_standard_weights' => [
            'label'       => 'Utiliser uniquement les masses phpVMS',
            'description' => 'Si cette option est activée, seules les masses passagers et bagages de phpVMS sont utilisées (au lieu des définitions des profils avion)',
        ],
        'use_custom_airframes' => [
            'label'       => 'Utiliser uniquement les profils avion personnalisés',
            'description' => 'Si cette option est activée, seuls les profils avion phpVMS sont proposés pour la planification (au lieu de la liste combinée)',
        ],
    ],
    'pireps' => [
        'disable_manual' => [
            'label'       => 'Désactiver les PIREPs manuels',
            'description' => 'Empêcher les pilotes de déposer des PIREPs depuis le site',
        ],
        'duplicate_check_time' => [
            'label'       => 'Délai de détection des PIREPs en double',
            'description' => 'Durée, en minutes, utilisée pour rechercher un PIREP en double',
        ],
        'tombstone_time' => [
            'label'       => 'Délai d’abandon',
            'description' => 'Durée, en heures, au bout de laquelle un PIREP en cours qui ne transmet plus est annulé. Mettez 0 pour ne jamais annuler un PIREP en raison de son ancienneté',
        ],
        'delete_cancelled_hours' => [
            'label'       => 'Supprimer les PIREPs annulés',
            'description' => 'Délai, en heures, avant suppression d’un PIREP annulé. Mettez 0 pour les conserver',
        ],
        'delete_rejected_hours' => [
            'label'       => 'Supprimer les PIREPs rejetés',
            'description' => 'Délai, en heures, avant suppression d’un PIREP rejeté. Mettez 0 pour les conserver',
        ],
        'handle_diversion' => [
            'label'       => 'Gérer les déroutements',
            'description' => 'Gérer automatiquement les déroutements (déplacer les actifs et créer un vol de repositionnement)',
        ],
        'auto_accept_flagged' => [
            'label'       => 'Accepter automatiquement les PIREPs signalés',
            'description' => 'Accepte automatiquement un PIREP signalé pour examen si le pilote ou le grade le permet. Il reste signalé',
        ],
    ],
    'pilots' => [
        'id_length' => [
            'label'       => 'Longueur du Pilote ID',
            'description' => 'La longueur de l’ID d’un pilote',
        ],
        'id_code' => [
            'label'       => 'Code du Pilote ID',
            'description' => 'Code ICAO fixe pour les Pilote ID',
        ],
        'id_range_enabled' => [
            'label'       => 'Activer une plage de Pilote ID',
            'description' => 'Limiter les nouveaux Pilote ID à une plage numérique',
        ],
        'id_range_start' => [
            'label'       => 'Début de la plage',
            'description' => 'Le plus petit Pilote ID attribuable lorsque la plage est activée',
        ],
        'id_range_end' => [
            'label'       => 'Fin de la plage',
            'description' => 'Le plus grand Pilote ID attribuable lorsque la plage est activée',
        ],
        'id_fill_gaps' => [
            'label'       => 'Combler les trous dans les Pilote ID',
            'description' => 'Attribuer le plus petit Pilote ID disponible au lieu de toujours incrémenter le plus grand',
        ],
        'id_reuse_deleted' => [
            'label'       => 'Réutiliser les Pilote ID (des utilisateurs supprimés)',
            'description' => 'Autoriser l’attribution de l’ID d’un pilote supprimé à un nouveau pilote',
        ],
        'auto_accept' => [
            'label'       => 'Accepter automatiquement les nouveaux pilotes',
            'description' => 'Accepter automatiquement un pilote à son inscription',
        ],
        'auto_leave_days' => [
            'label'       => 'Jours avant mise en congé du pilote',
            'description' => 'Passer automatiquement un pilote au statut EN CONGÉ après N jours sans activité',
        ],
        'hide_inactive' => [
            'label'       => 'Masquer les pilotes inactifs',
            'description' => 'Ne pas afficher les pilotes inactifs dans la vue publique',
        ],
        'restrict_to_company' => [
            'label'       => 'Limiter les vols à la compagnie',
            'description' => 'Limiter les vols à la compagnie de l’utilisateur',
        ],
        'allow_transfer_hours' => [
            'label'       => 'Autoriser le transfert d’heures',
            'description' => 'Permettre d’indiquer des heures transférées sur la page d’inscription, affichées sur la page de profil',
        ],
        'count_transfer_hours' => [
            'label'       => 'Compter les heures transférées dans les calculs',
            'description' => 'Compter les heures transférées dans les calculs, comme les grades et le total des heures',
        ],
    ],
    'notifications' => [
        'discord_public_route' => [
            'label'       => 'Route Discord publique',
            'description' => 'Destination des notifications publiques : une URL de webhook Discord, ou un ID de salon pour publier via votre bot (un ID de salon nécessite que DISCORD_BOT_TOKEN soit défini)',
        ],
        'discord_private_route' => [
            'label'       => 'Route Discord privée',
            'description' => 'Destination des notifications privées (équipe) : une URL de webhook Discord, ou un ID de salon pour publier via votre bot (un ID de salon nécessite que DISCORD_BOT_TOKEN soit défini)',
        ],
        'discord_color_success' => [
            'label'       => 'Couleur Discord : succès',
            'description' => 'Messages pour les PIREPs déposés, récompenses, changements de grade, tours terminés, finances mensuelles, actualités et nouveaux utilisateurs',
        ],
        'discord_color_warning' => [
            'label'       => 'Couleur Discord : en cours',
            'description' => 'Messages pour les mises à jour courantes du statut des vols',
        ],
        'discord_color_error' => [
            'label'       => 'Couleur Discord : problème',
            'description' => 'Messages pour les déroutements, annulations, pauses et urgences',
        ],
        'discord_pirep_status' => [
            'label'       => 'Messages PIREP Discord (public)',
            'description' => 'Messages de statut des PIREPs (seuls les événements clés sont envoyés)',
        ],
        'mail_pirep_admin' => [
            'label'       => 'PIREP déposé (administrateur)',
            'description' => 'E-mails envoyés aux administrateurs lors du dépôt d’un PIREP',
        ],
        'mail_pirep_user_ack' => [
            'label'       => 'PIREP accepté (pilote)',
            'description' => 'E-mails de PIREP accepté envoyés aux pilotes',
        ],
        'mail_pirep_user_rej' => [
            'label'       => 'PIREP rejeté (pilote)',
            'description' => 'E-mails de PIREP rejeté envoyés aux pilotes',
        ],
        'mail_news' => [
            'label'       => 'E-mails d’actualités',
            'description' => 'E-mails d’actualités envoyés à tous les membres',
        ],
        'discord_award_awarded' => [
            'label'       => 'Message Discord de récompense (public)',
            'description' => 'Envoyer une notification Discord lorsqu’un utilisateur reçoit une récompense',
        ],
        'discord_user_rank_changed' => [
            'label'       => 'Changement de grade Discord (public)',
            'description' => 'Envoyer une notification Discord lorsque le grade d’un utilisateur change',
        ],
        'discord_pirep_diverted' => [
            'label'       => 'PIREP dérouté Discord (public)',
            'description' => 'Envoyer une notification Discord lorsqu’un PIREP est dérouté',
        ],
        'discord_pirep_filed' => [
            'label'       => 'Message Discord de PIREP déposé (public)',
            'description' => 'Envoyer une notification Discord lorsqu’un PIREP est déposé',
        ],
        'discord_tour_completed' => [
            'label'       => 'Tour terminé sur Discord (public)',
            'description' => 'Envoyer une notification Discord lorsqu’un pilote termine un tour',
        ],
        'discord_news' => [
            'label'       => 'Actualités sur Discord (public)',
            'description' => 'Envoyer une notification Discord lorsqu’une actualité publique est annoncée',
        ],
        'discord_user_registered' => [
            'label'       => 'Nouvel utilisateur sur Discord (privé)',
            'description' => 'Envoyer une notification Discord au salon du staff lorsqu’un nouvel utilisateur s’est inscrit et a vérifié son e-mail',
        ],
        'discord_monthly_finances' => [
            'label'       => 'Finances mensuelles sur Discord (privé)',
            'description' => 'Le 1er de chaque mois, envoyer au salon du staff les revenus, les dépenses et le résultat de chaque compagnie pour le mois précédent',
        ],
    ],
    'fares' => [
        'auto_price' => [
            'label'       => 'Tarification automatique',
            'description' => 'Calculer les prix des tarifs des PIREPs à partir de la distance, de la catégorie de siège et du type de compagnie au lieu d’utiliser les prix configurés des tarifs, sous-flottes et vols',
        ],
        'low_cost_multiplier' => [
            'label'       => 'Multiplicateur des compagnies low-cost',
            'description' => 'Multiplicateur appliqué au prix automatique lorsque la compagnie du PIREP est marquée comme low-cost',
        ],
    ],
    'cron' => [
        'random_id' => [
            'label'       => 'ID aléatoire du cron',
            'description' => '',
        ],
    ],
    'registry' => [
        'va_global_id' => [
            'label'       => 'ID global de la VA',
            'description' => '',
        ],
        'public_key' => [
            'label'       => 'Clé publique du registre',
            'description' => '',
        ],
    ],
    'branding' => [
        'brand_color' => [
            'label'       => 'Couleur de la marque',
            'description' => '',
        ],
    ],
    'errors' => [
        'bid_expiry_negative' => 'L’expiration des réservations ne peut pas être négative.',
    ],
];
