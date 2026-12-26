<?php

declare(strict_types=1);

return [
    'errors' => [
        'already_installed'    => 'Addon già installato: :name',
        'not_installed'        => 'Addon non installato: :name',
        'older_version'        => 'La versione :version è precedente a quella installata (:installed).',
        'update_active_theme'  => 'Questo aggiornamento rinomina o rimuove il tema attivo ":theme". Seleziona prima un altro tema.',
        'active_theme_disable' => 'Il tema ":theme" è quello attivo e non può essere disattivato. Seleziona prima un altro tema.',
        'active_theme_delete'  => 'Il tema ":theme" è quello attivo e non può essere eliminato. Seleziona prima un altro tema.',
        'other_addon'          => 'Il pacchetto contiene l\'addon ":actual", non ":expected".',
        'invalid_name'         => 'Nome addon non valido: :name',
        'invalid_theme_name'   => 'Nome del tema non valido: ":name". Usa lettere, cifre, "-" e "_".',
        'theme_exists'         => 'Esiste già un tema chiamato ":name".',
        'bundled_delete'       => 'L\'addon ":name" è incluso in phpVMS e non può essere eliminato.',
        'bundled_disable'      => 'L\'addon ":name" è incluso in phpVMS e non può essere disattivato.',
        'update_failed'        => 'Aggiornamento non riuscito: :error',
    ],
];
