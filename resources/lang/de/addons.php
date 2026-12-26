<?php

declare(strict_types=1);

return [
    'errors' => [
        'already_installed'    => 'Addon bereits installiert: :name',
        'not_installed'        => 'Addon nicht installiert: :name',
        'older_version'        => 'Version :version ist älter als die installierte :installed.',
        'update_active_theme'  => 'Dieses Update benennt das aktive Theme ":theme" um oder entfernt es. Wähle zuerst ein anderes Theme aus.',
        'active_theme_disable' => 'Das Theme ":theme" ist aktiv und kann nicht deaktiviert werden. Wähle zuerst ein anderes Theme aus.',
        'active_theme_delete'  => 'Das Theme ":theme" ist aktiv und kann nicht gelöscht werden. Wähle zuerst ein anderes Theme aus.',
        'other_addon'          => 'Das Paket enthält das Addon ":actual", nicht ":expected".',
        'invalid_name'         => 'Ungültiger Addon-Name: :name',
        'invalid_theme_name'   => 'Ungültiger Theme-Name: ":name". Verwende Buchstaben, Ziffern, "-" und "_".',
        'theme_exists'         => 'Ein Theme namens ":name" existiert bereits.',
        'bundled_delete'       => 'Das Addon ":name" wird mit phpVMS ausgeliefert und kann nicht gelöscht werden.',
        'bundled_disable'      => 'Das Addon ":name" wird mit phpVMS ausgeliefert und kann nicht deaktiviert werden.',
        'update_failed'        => 'Update fehlgeschlagen: :error',
    ],
];
