<?php

declare(strict_types=1);

return [
    'errors' => [
        'already_installed'    => 'Extension déjà installée : :name',
        'not_installed'        => 'Extension non installée : :name',
        'older_version'        => 'La version :version est plus ancienne que la version installée :installed.',
        'update_active_theme'  => 'Cette mise à jour renomme ou supprime le thème actif ":theme". Sélectionnez d’abord un autre thème.',
        'active_theme_disable' => 'Le thème ":theme" est le thème actif et ne peut pas être désactivé. Sélectionnez d’abord un autre thème.',
        'active_theme_delete'  => 'Le thème ":theme" est le thème actif et ne peut pas être supprimé. Sélectionnez d’abord un autre thème.',
        'other_addon'          => 'Le paquet contient l’extension ":actual", et non ":expected".',
        'invalid_name'         => 'Nom d’extension invalide : :name',
        'invalid_theme_name'   => 'Nom de thème invalide : ":name". Utilisez des lettres, des chiffres, "-" et "_".',
        'theme_exists'         => 'Un thème nommé ":name" existe déjà.',
        'bundled_delete'       => 'L’extension ":name" est fournie avec phpVMS et ne peut pas être supprimée.',
        'bundled_disable'      => 'L’extension ":name" est fournie avec phpVMS et ne peut pas être désactivée.',
        'update_failed'        => 'Échec de la mise à jour : :error',
    ],
];
