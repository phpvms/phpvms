<?php

declare(strict_types=1);

return [
    401 => [
        'title'   => 'Acceso no autorizado',
        'message' => 'Bueno, esto es embarazoso, no estás autorizado a acceder o realizar esta acción. Clic <a href=":link">aquí</a> para retroceder a la página de inicio.',
    ],
    404 => [
        'title'     => 'Página no encontrada',
        'message'   => 'Bueno, esto es embarazoso, la página solicitada no existe.Clic <a href=":link">aquí</a> para retroceder a la página de inicio.',
        'not_exist' => 'La página solicitada no existe.',
    ],
    500 => [
        'title'   => 'Error del servidor',
        'message' => 'Algo ha ido mal por nuestra parte. Si eres piloto, explica a tu webmaster qué hiciste para llegar aquí.',
    ],
    503 => [
        'title'   => 'Error interno',
        'message' => 'Ocurrió un error',
    ],
    'addon_process' => [
        'timeout' => 'La actualización no terminó en :seconds segundos.',
        'killed'  => 'El servidor detuvo el proceso de PHP (señal :signal). Puede que el servidor se haya quedado sin memoria.',
        'stopped' => 'El proceso de PHP terminó con el código :code.',
    ],
    'database_unreachable' => [
        'title'   => 'No disponible temporalmente',
        'message' => 'Este sitio está caído en este momento. Vuelve a intentarlo en breve.',
    ],
    'not_installed' => [
        'title'   => 'Aún sin configurar',
        'message' => 'phpvms todavía no está configurado. Si gestionas este sitio, abre el instalador para terminar la configuración.',
        'link'    => 'Abrir el instalador',
    ],
    'not_authorized'         => 'Bueno, esto es embarazoso, no estás autorizado a acceder o realizar esta función.',
    'go_home'                => 'Ir al inicio',
    'go_back'                => 'Volver',
    'page_missing'           => 'Bueno, esto es embarazoso, la página solicitada no existe.',
    'inform_webmaster'       => 'Si eres un usuario normal, informa a tu webmaster de este error indicando los pasos con los que lo has provocado.',
    'for_administrators'     => 'Para administradores:',
    'check_logs'             => 'Consulta los registros de Laravel para ver los detalles del error',
    'enable_debug'           => 'Activa :setting en el archivo de entorno y vuelve a visitar esta página',
    'disable_debug'          => 'Una vez activado :setting, por motivos de seguridad, recuerda desactivarlo cuando hayas terminado.',
    'once_more_information'  => 'Cuando tengas más información:',
    'ask_for_help'           => 'Pide ayuda aportando todos los detalles necesarios',
    'resolve_yourself'       => 'Intenta resolver el problema por tu cuenta si es posible',
    'screenshot_notice'      => 'Compartir una captura de pantalla de esta página no ayudará. Incluye información detallada en su lugar.',
    'docs_link'              => 'Documentación de phpVMS | Cómo obtener ayuda',
    'maintenance_page_title' => 'Mantenimiento del servidor',
    'maintenance_title'      => '¡Volvemos enseguida!',
    'maintenance_message'    => 'Nuestro servidor está en mantenimiento; volveremos a estar en línea en breve. ¡Gracias por tu paciencia!',
    'page_forbidden'         => 'No tienes permiso para acceder a esta página.',
    'action_unavailable'     => 'Esta acción no está disponible en este momento.',
];
