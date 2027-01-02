<?php

declare(strict_types=1);

return [
    'discord' => [
        /*
         * Broadcast announcements address a Discord channel rather than a
         * request, so these resolve against the application locale.
         */
        'fields' => [
            'dep_airport'  => 'Aéroport de dép.',
            'arr_airport'  => 'Aéroport d’arr.',
            'equipment'    => 'Équipement',
            'flight_time'  => 'Temps de vol',
            'distance'     => 'Distance',
            'landing_rate' => 'Taux de touché',
            'legs'         => 'Étapes',
        ],

        'pirep_filed'        => 'Vol :ident déposé',
        'pirep_filed_status' => 'Le vol :ident :verb',
        'pirep_diverted'     => 'Vol :ident dérouté',

        'diverted' => [
            'pilot_in_command'   => 'Commandant de bord : :pilot',
            'flight_no'          => 'N° de vol',
            'orig'               => 'Orig.',
            'dest'               => 'Dest.',
            'equipment'          => 'Équipement',
            'diverted'           => 'Dérouté',
            'reason'             => 'Motif',
            'not_reported'       => 'Non signalé',
            'reason_crashed'     => 'Accident près de :airport',
            'reason_operational' => 'Opérationnel',
        ],
        'flight_by'             => 'Vol de :mention',
        'award_received'        => 'Récompense :award obtenue',
        'awarded_to'            => 'Décernée à :mention',
        'rank_changed'          => 'Changement de grade : :rank',
        'rank_changed_for'      => 'Changement de grade pour :mention',
        'news'                  => 'Actualité : :subject',
        'read_more'             => 'Lire la suite',
        'user_registered'       => 'Nouvel utilisateur inscrit : :ident',
        'tour_completed'        => 'Tour :tour terminé',
        'tour_completed_by'     => 'Effectué par :mention',
        'monthly_finances'      => 'Finances de :month',
        'monthly_finances_line' => '**:airline** (:currency) : revenus :credits, dépenses :debits, résultat **:net**',

        /*
         * Verbs completing "Flight <ident> ...", keyed by PirepPhase value.
         */
        'status' => [
            'INI' => 'est initialisé',
            'SCH' => 'est programmé',
            'BST' => 'est en cours d’embarquement',
            'RDT' => 'est prêt pour le démarrage',
            'PBT' => 'est en repoussage',
            'OFB' => 'est parti',
            'DIR' => 'est prêt pour le dégivrage',
            'DIC' => 'est en cours de dégivrage',
            'GRT' => 'effectue un retour au sol',
            'TXI' => 'roule au sol',
            'TOF' => 'a décollé',
            'ICL' => 'est en montée initiale',
            'TKO' => 'est en route',
            'ENR' => 'est en route',
            'DV'  => 'a été dérouté',
            'TEN' => 'est en approche',
            'APR' => 'est en approche',
            'FIN' => 'est en approche finale',
            'LDG' => 'est à l’atterrissage',
            'LAN' => 'a atterri',
            'ONB' => 'est arrivé',
            'ARR' => 'est arrivé',
            'DX'  => 'est annulé',
            'PSD' => 'est en pause',
            'EMG' => 'est en descente d’urgence',
        ],
    ],
    'mail' => [
        'thanks'         => 'Merci,',
        'pirep_accepted' => [
            'title'   => 'PIREP accepté !',
            'body'    => 'Votre PIREP a été accepté',
            'subject' => 'PIREP accepté !',
        ],
        'pirep_rejected' => [
            'title'   => 'PIREP rejeté !',
            'body'    => 'Votre PIREP a été rejeté',
            'subject' => 'PIREP rejeté !',
        ],
        'invite' => [
            'title'   => 'Vous avez été invité à rejoindre :app !',
            'body'    => 'Vous pouvez utiliser le lien ci-dessous pour créer un compte avec cette adresse e-mail.',
            'button'  => 'S’inscrire maintenant',
            'subject' => 'Vous avez été invité à rejoindre :app',
        ],
        'management'        => 'La direction, :app',
        'new_login_details' => [
            'intro'          => 'Voici vos nouveaux identifiants de connexion pour :app :',
            'do_not_share'   => 'Ne partagez ces informations avec personne !',
            'email'          => 'Adresse e-mail :',
            'password'       => 'Mot de passe temporaire :',
            'ready'          => 'Votre compte est maintenant prêt à être utilisé.',
            'reset_password' => 'Lors de votre première connexion, veuillez réinitialiser votre mot de passe.',
            'button'         => 'Se connecter et réinitialiser le mot de passe',
        ],
        'thanks_for_signing_up' => 'Merci pour votre inscription, :name !',
        'user_pending'          => [
            'body'    => 'Vous serez averti dès que votre compte sera approuvé !',
            'subject' => 'Votre inscription est en attente',
        ],
        'user_registered' => [
            'body'    => 'Votre compte est prêt à être utilisé.',
            'button'  => 'Accéder à votre compte !',
            'subject' => 'Bienvenue chez :app !',
        ],
        'user_rejected' => [
            'title'   => 'Bonjour :name,',
            'body'    => 'Votre inscription à notre compagnie a été refusée. Veuillez contacter un administrateur pour toute question.',
            'subject' => 'Votre inscription a été refusée',
        ],
        'pilot_id_range' => [
            'title'    => 'Utilisation de la plage de Pilote ID',
            'capacity' => 'La plage de Pilote ID configurée (:start-:end) est utilisée à :percent%.',
            'in_use'   => ':taken Pilote ID sur :total sont utilisés.',
            'subject'  => 'Plage de Pilote ID utilisée à :percent%',
        ],
        'pirep_submitted' => [
            'title'   => 'Nouveau PIREP envoyé',
            'body'    => 'Un nouveau PIREP a été envoyé par :pilot',
            'subject' => 'Nouveau PIREP envoyé',
        ],
        'admin_user_registered' => [
            'title'   => 'Un nouvel utilisateur s’est inscrit !',
            'name'    => 'Nom : :name !',
            'email'   => 'E-mail : :email',
            'state'   => 'État : :state',
            'subject' => 'Un nouvel utilisateur s’est inscrit',
        ],
        'admin_user_leave' => [
            'title'            => 'Un pilote est en congé',
            'pilot'            => 'Pilote : :pilot',
            'last_pirep'       => 'Dernier PIREP : :date',
            'no_pirep'         => 'Aucun PIREP pour le moment',
            'last_login'       => 'Dernière connexion : :date',
            'never_signed_in'  => 'Ne s’est jamais connecté',
            'view_pilot'       => 'Voir le pilote',
            'subject'          => 'Un pilote est marqué en congé',
            'returned_title'   => 'Un pilote est de retour de congé',
            'returned_subject' => 'Un pilote est de retour de congé',
        ],
    ],
    'email_failure' => [
        'title'          => 'Échec de l’envoi de l’e-mail',
        'body'           => 'Échec de l’envoi de l’e-mail : :error',
        'body_recipient' => 'Échec de l’e-mail à :recipient : :error',
    ],
    'journal_currency' => [
        'updated'      => 'Devises des journaux mises à jour',
        'updated_body' => 'Les journaux et les transactions sont désormais en :currency.',
        'failed'       => 'Échec de la mise à jour de la devise des journaux',
    ],
    'addons' => [
        'v7_skipped'      => 'Des modules phpvms 7 ont été ignorés',
        'v7_skipped_body' => 'Ces modules nécessitent une version 8.x et ne sont pas chargés : :modules. Leurs fichiers et leurs données sont conservés.',
        'disabled'        => 'L’extension ":name" a été désactivée',
        'disabled_body'   => ':source a échoué : :error Corrigez l’extension, puis réactivez-la.',
    ],
    'pilot_id_range' => [
        'title' => 'Plage de Pilote ID utilisée à :percent%',
        'body'  => ':taken Pilote ID sur :total sont utilisés (plage :start-:end).',
    ],
];
