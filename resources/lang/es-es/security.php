<?php

declare(strict_types=1);

/*
 * Two-factor authentication and passkeys: the sign-in pages and the profile's Security section.
 */
return [
    'title'             => 'Seguridad',
    'description'       => 'Autenticación de dos factores y claves de acceso',
    'confirm_to_manage' => 'Confirma tu contraseña para cambiar la autenticación de dos factores o las claves de acceso.',
    'manage'            => 'Gestionar',

    'two_factor' => [
        'title'               => 'Autenticación de dos factores',
        'description'         => 'Pide un código de una aplicación de autenticación cada vez que inicies sesión con tu contraseña.',
        'on'                  => 'Activada',
        'off'                 => 'Desactivada',
        'enable'              => 'Activar',
        'disable'             => 'Desactivar',
        'setup'               => 'Escanea este código QR con tu aplicación de autenticación, o introduce la clave de configuración, y escribe el código de 6 dígitos que muestre.',
        'setup_key'           => 'Clave de configuración',
        'code'                => 'Código de autenticación',
        'confirm'             => 'Confirmar',
        'cancel'              => 'Cancelar',
        'recovery_codes'      => 'Códigos de recuperación',
        'recovery_codes_help' => 'Guarda estos códigos en un lugar seguro. Cada uno te permite iniciar sesión una vez si pierdes tu aplicación de autenticación.',
        'regenerate'          => 'Nuevos códigos de recuperación',
        'unavailable'         => 'La autenticación de dos factores no está disponible en este sitio.',
    ],

    'passkeys' => [
        'title'            => 'Claves de acceso',
        'description'      => 'Inicia sesión con tu huella, tu cara o el PIN del dispositivo en lugar de la contraseña.',
        'sign_in'          => 'Iniciar sesión con una clave de acceso',
        'name'             => 'Nombre de la clave de acceso',
        'name_placeholder' => 'p. ej. MacBook, iPhone',
        'add'              => 'Añadir clave de acceso',
        'remove'           => 'Quitar',
        'none'             => 'Todavía no hay claves de acceso.',
        'added_on'         => 'Añadida el :date',
        'last_used'        => 'último uso :date',
        'failed'           => 'No se ha podido usar la clave de acceso. Inténtalo de nuevo.',
        'unsupported'      => 'Este navegador no es compatible con las claves de acceso.',
    ],

    'challenge' => [
        'title'             => 'Autenticación de dos factores',
        'code_help'         => 'Introduce el código de 6 dígitos de tu aplicación de autenticación.',
        'recovery_help'     => 'Introduce uno de tus códigos de recuperación.',
        'recovery_code'     => 'Código de recuperación',
        'use_recovery_code' => 'Usar un código de recuperación',
        'use_code'          => 'Usar un código de autenticación',
        'submit'            => 'Iniciar sesión',
    ],

    'confirm_password' => [
        'title'        => 'Confirma tu contraseña',
        'description'  => 'Esta es una zona segura. Confirma tu contraseña para continuar.',
        'submit'       => 'Confirmar',
        'with_passkey' => 'Confirmar con una clave de acceso',
    ],

    // Keyed by the `status` Fortify and Passkeys flash after a form post.
    'status' => [
        'two-factor-authentication-enabled'   => 'Termina de configurar la autenticación de dos factores a continuación.',
        'two-factor-authentication-confirmed' => 'La autenticación de dos factores está activada. Guarda tus códigos de recuperación.',
        'two-factor-authentication-disabled'  => 'La autenticación de dos factores está desactivada.',
        'recovery-codes-generated'            => 'Se han creado nuevos códigos de recuperación. Los antiguos ya no funcionan.',
        'passkey-added'                       => 'Clave de acceso añadida.',
        'passkey-deleted'                     => 'Clave de acceso eliminada.',
    ],
];
