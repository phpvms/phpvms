<?php

declare(strict_types=1);

return [
    401 => [
        'title'   => 'Accès Non Autorisé',
        'message' => 'Embarrassant, vous n\'êtes pas autorisé à accéder à cette page ou à exécuter cette fonction. Cliquez <a href=":link">ici</a> pour revenir à la page d\'accueil.',
    ],
    404 => [
        'title'     => 'Page Non Trouvée',
        'message'   => 'Embarrassant, la page demandée n\'existe pas. Cliquez <a href=":link">ici</a> pour revenir à la page accueil.',
        'not_exist' => 'La page demandée n’existe pas.',
    ],
    500 => [
        'title'   => 'Erreur serveur',
        'message' => 'Un problème est survenu de notre côté. Si vous êtes pilote, indiquez à votre webmaster ce que vous avez fait pour arriver ici.',
    ],
    503 => [
        'title'   => 'Erreur Interne',
        'message' => "Une Erreur s'est Produite",
    ],
    'addon_process' => [
        'timeout' => 'La mise à jour ne s’est pas terminée en :seconds secondes.',
        'killed'  => 'Le serveur a arrêté le processus PHP (signal :signal). Le serveur manque peut-être de mémoire.',
        'stopped' => 'Le processus PHP s’est terminé avec le code :code.',
    ],
    'database_unreachable' => [
        'title'   => 'Temporairement indisponible',
        'message' => 'Ce site est actuellement hors service. Veuillez réessayer dans quelques instants.',
    ],
    'not_installed' => [
        'title'   => 'Pas encore configuré',
        'message' => 'phpvms n’est pas encore configuré. Si vous gérez ce site, ouvrez l’installateur pour terminer la configuration.',
        'link'    => 'Ouvrir l’installateur',
    ],
    'not_authorized'         => 'Voilà qui est embarrassant : vous n’êtes pas autorisé à accéder à cette fonction ou à l’exécuter.',
    'go_home'                => 'Retour à l’accueil',
    'go_back'                => 'Retour',
    'page_missing'           => 'Voilà qui est embarrassant : la page demandée n’existe pas.',
    'inform_webmaster'       => 'Si vous êtes un utilisateur, veuillez signaler cette erreur à votre webmaster en précisant les étapes qui vous y ont conduit.',
    'for_administrators'     => 'Pour les administrateurs :',
    'check_logs'             => 'Consultez les logs Laravel pour obtenir le détail de l’erreur',
    'enable_debug'           => 'Activez :setting dans le fichier d’environnement et rechargez cette page',
    'disable_debug'          => 'Après avoir activé :setting, n’oubliez pas, pour des raisons de sécurité, de le désactiver une fois terminé.',
    'once_more_information'  => 'Une fois que vous avez plus d’informations :',
    'ask_for_help'           => 'Demandez de l’aide en fournissant tous les détails nécessaires',
    'resolve_yourself'       => 'Essayez de résoudre le problème vous-même si possible',
    'screenshot_notice'      => 'Partager une capture d’écran de cette page n’aidera pas. Fournissez plutôt des informations détaillées.',
    'docs_link'              => 'Documentation phpVMS | Obtenir de l’aide',
    'maintenance_page_title' => 'Maintenance du serveur',
    'maintenance_title'      => 'Nous revenons tout de suite !',
    'maintenance_message'    => 'Notre serveur est en cours de maintenance, nous serons bientôt de retour en ligne. Merci de votre patience !',
    'page_forbidden'         => 'Vous n’avez pas l’autorisation d’accéder à cette page.',
    'action_unavailable'     => 'Cette action n’est pas disponible pour le moment.',
];
