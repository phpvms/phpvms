<?php

declare(strict_types=1);

return [
    'errors' => [
        'already_installed'    => 'El complemento ya está instalado: :name',
        'not_installed'        => 'El complemento no está instalado: :name',
        'older_version'        => 'La versión :version es anterior a la instalada :installed.',
        'update_active_theme'  => 'Esta actualización renombra o elimina el tema activo ":theme". Selecciona primero otro tema.',
        'active_theme_disable' => 'El tema ":theme" es el tema activo y no se puede desactivar. Selecciona primero otro tema.',
        'active_theme_delete'  => 'El tema ":theme" es el tema activo y no se puede eliminar. Selecciona primero otro tema.',
        'other_addon'          => 'El paquete contiene el complemento ":actual", no ":expected".',
        'invalid_name'         => 'Nombre de complemento no válido: :name',
        'invalid_theme_name'   => 'Nombre de tema no válido: ":name". Usa letras, dígitos, "-" y "_".',
        'theme_exists'         => 'Ya existe un tema llamado ":name".',
        'bundled_delete'       => 'El complemento ":name" viene incluido con phpVMS y no se puede eliminar.',
        'bundled_disable'      => 'El complemento ":name" viene incluido con phpVMS y no se puede desactivar.',
        'update_failed'        => 'La actualización ha fallado: :error',
    ],
];
