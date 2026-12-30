<?php

declare(strict_types=1);

return [
    // Admin OAuth client resource
    'client'                  => 'Cliente OAuth',
    'clients'                 => 'Clientes OAuth',
    'client_name'             => 'Nombre',
    'client_type'             => 'Tipo de cliente',
    'client_type_hint'        => 'Authorization Code es para aplicaciones de terceros con secreto; PKCE es para aplicaciones públicas (móvil/SPA) sin secreto; Client Credentials es para el acceso entre máquinas.',
    'type_authorization_code' => 'Authorization Code (confidencial)',
    'type_pkce'               => 'Authorization Code + PKCE (público)',
    'type_client_credentials' => 'Client Credentials (entre máquinas)',
    'redirect_uris'           => 'URI de redirección',
    'redirect_uris_hint'      => 'Adónde se devuelve a los usuarios después de autorizar. Pulsa Intro para añadir cada URI.',
    'grant_types'             => 'Tipos de concesión',
    'confidential'            => 'Confidencial',
    'public_pkce'             => 'Público (PKCE)',
    'revoked'                 => 'Revocado',
    'revoked_hint'            => 'Los clientes revocados ya no se pueden usar para obtener ni usar tokens.',
    'rotate_secret'           => 'Rotar secreto',
    'rotate_secret_confirm'   => 'Esto genera un secreto nuevo e invalida de inmediato el actual. Cualquier aplicación que use el secreto antiguo dejará de funcionar hasta que se actualice.',
    'secret_created_title'    => 'Secreto del cliente: cópialo ahora',
    'secret_rotated_title'    => 'Nuevo secreto del cliente: cópialo ahora',
    'secret_created_body'     => 'ID de cliente: :id — Secreto: :secret. Este secreto se guarda cifrado con hash y no se volverá a mostrar.',

    // User Connections UI
    'connections'                 => 'Conexiones',
    'connections_intro'           => 'Gestiona las aplicaciones y tokens que pueden acceder a la API en tu nombre.',
    'authorized_apps'             => 'Aplicaciones autorizadas',
    'authorize_request'           => ':client solicita permiso para acceder a tu cuenta.',
    'no_authorized_apps'          => 'No has autorizado ninguna aplicación.',
    'revoke'                      => 'Revocar',
    'confirm_revoke_token'        => '¿Revocar este token?',
    'confirm_revoke_connection'   => '¿Revocar esta aplicación?',
    'scopes'                      => 'Ámbitos',
    'personal_access_tokens'      => 'Tokens de acceso personal',
    'personal_access_tokens_hint' => 'Crea un token para usar la API desde tus propios scripts o cliente ACARS. Elige solo los ámbitos que necesites.',
    'create_token'                => 'Crear token',
    'token_name'                  => 'Nombre del token',
    'no_tokens'                   => 'No has creado ningún token de acceso personal.',
    'token_created_title'         => 'Tu nuevo token de acceso personal',
    'token_created_body'          => 'Cópialo ahora: no se volverá a mostrar.',
    'created'                     => 'Creado',
    'expires'                     => 'Caduca',
    'select_scopes'               => 'Seleccionar ámbitos',

    // Device code sign-in
    'device_title'          => 'Iniciar sesión en una aplicación',
    'device_intro'          => 'Introduce el código que muestra tu aplicación.',
    'device_code_invalid'   => 'Este código es incorrecto o ha caducado. Vuelve a iniciar sesión desde tu aplicación.',
    'device_compare'        => 'Comprueba que este código es el mismo que aparece en :client. Confirma solo si has iniciado tú esta sesión.',
    'device_approved_title' => 'Acceso concedido',
    'device_denied_title'   => 'Acceso denegado',
    'device_return'         => 'Ya puedes volver a tu aplicación.',

    // Legacy api key section
    'legacy_key_deprecated' => 'La clave API se está sustituyendo por tokens de acceso personal con ámbitos. Es preferible crear un token de acceso personal arriba.',
    'scope'                 => [
        'all'            => 'Acceso total a toda la API',
        'airlines_read'  => 'Leer aerolíneas',
        'airports_read'  => 'Leer aeropuertos',
        'assets_read'    => 'Leer recursos privados (sonidos, liveries y similares)',
        'fleet_read'     => 'Leer flota y aeronaves',
        'flights_read'   => 'Leer vuelos, programaciones y briefings',
        'pireps_read'    => 'Leer tus PIREPs y sus detalles',
        'pireps_write'   => 'Enviar y actualizar PIREPs, y enviar datos ACARS',
        'user_read'      => 'Leer tu perfil, flota y PIREPs',
        'bids_write'     => 'Crear y eliminar reservas de vuelos',
        'settings_write' => 'Actualizar los ajustes de tu cuenta',
    ],
];
