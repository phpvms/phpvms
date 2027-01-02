<?php

declare(strict_types=1);

/*
 * Labels and descriptions of the core settings, by group and setting name.
 * See App\Support\Settings\SettingDefinition::label().
 */
return [
    'general' => [
        'site_name' => [
            'label'       => 'Nombre del sitio',
            'description' => 'El nombre de la aerolínea que se muestra en el panel de administración y en la web',
        ],
        'theme' => [
            'label'       => 'Tema actual',
            'description' => 'El tema activo actualmente',
        ],
        'start_date' => [
            'label'       => 'Fecha de inicio',
            'description' => 'La fecha en que empezó tu aerolínea virtual',
        ],
        'admin_email' => [
            'label'       => 'Correo del administrador',
            'description' => 'Correo al que se envían los avisos del sistema, etc.',
        ],
        'check_prerelease_version' => [
            'label'       => 'Versiones preliminares en la comprobación de versiones',
            'description' => 'Incluir versiones beta y otras preliminares al buscar una versión nueva',
        ],
        'telemetry' => [
            'label'       => 'Enviar telemetría a phpvms',
            'description' => 'Envía la versión de phpvms, la versión de PHP y el tipo y la versión de la base de datos, con un ID aleatorio, después de una instalación, después de cada actualización y unas dos veces al mes. No se envían el nombre de la aerolínea, la dirección web ni el correo electrónico.',
        ],
        'google_analytics_id' => [
            'label'       => 'ID de seguimiento de Google Analytics',
            'description' => 'Introduce tu ID de seguimiento de Google Analytics',
        ],
        'record_user_ip' => [
            'label'       => 'Registrar la dirección IP del usuario',
            'description' => 'Registra la dirección IP del usuario al registrarse o iniciar sesión',
        ],
        'invite_only_registrations' => [
            'label'       => 'Registro solo por invitación',
            'description' => 'Si se marca, solo podrán registrarse los usuarios con invitación',
        ],
        'disable_registrations' => [
            'label'       => 'Desactivar registros',
            'description' => 'Si se marca, los registros se desactivarán y solo los administradores podrán añadir pilotos',
        ],
        'auto_language_detection' => [
            'label'       => 'Detección automática de idioma',
            'description' => 'Si se marca, el idioma de la aplicación se deducirá de las preferencias del navegador',
        ],
    ],
    'authentication' => [
        'two_factor_enabled' => [
            'label'       => 'Autenticación de dos factores',
            'description' => 'Permite a los pilotos proteger su cuenta con una aplicación de autenticación y códigos de recuperación. Si se desactiva, nadie podrá activarla, pero a los pilotos que ya la usan se les seguirá pidiendo un código',
        ],
        'passkeys_enabled' => [
            'label'       => 'Claves de acceso',
            'description' => 'Permite a los pilotos añadir claves de acceso e iniciar sesión con ellas. Requiere HTTPS en el dominio de APP_URL',
        ],
    ],
    'captcha' => [
        'enabled' => [
            'label'       => 'hCaptcha activado',
            'description' => 'Si hCaptcha está activado',
        ],
        'site_key' => [
            'label'       => 'Clave del sitio de hCaptcha',
            'description' => 'Tu clave del sitio de hCaptcha',
        ],
        'secret_key' => [
            'label'       => 'Clave secreta de hCaptcha',
            'description' => 'Tu clave secreta de hCaptcha',
        ],
    ],
    'units' => [
        'currency' => [
            'label'       => 'Moneda',
            'description' => 'La moneda que se va a usar',
        ],
        'distance' => [
            'label'       => 'Unidades de distancia',
            'description' => 'La unidad de distancia que se muestra',
        ],
        'weight' => [
            'label'       => 'Unidades de peso',
            'description' => 'La unidad de peso que se muestra',
        ],
        'speed' => [
            'label'       => 'Unidades de velocidad',
            'description' => 'La unidad de velocidad que se muestra',
        ],
        'altitude' => [
            'label'       => 'Unidades de altitud',
            'description' => 'La unidad de altitud que se muestra',
        ],
        'fuel' => [
            'label'       => 'Unidades de combustible',
            'description' => 'Las unidades de combustible que se muestran',
        ],
        'volume' => [
            'label'       => 'Unidades de volumen',
            'description' => 'Las unidades de volumen que se muestran',
        ],
        'temperature' => [
            'label'       => 'Unidades de temperatura',
            'description' => 'Las unidades de temperatura',
        ],
    ],
    'livemap' => [
        'live_time' => [
            'label'       => 'Tiempo de vuelos completados',
            'description' => 'Cuánto tiempo permanece un vuelo en el mapa después de dejar de estar en curso, en minutos',
        ],
        'idle_time' => [
            'label'       => 'Tiempo de vuelos parados',
            'description' => 'Cuánto tiempo permanece en el mapa un vuelo que no se mueve, en minutos. Incluye los vuelos en pausa y los preenviados que todavía no han salido',
        ],
        'center_coords' => [
            'label'       => 'Coordenadas del centro',
            'description' => 'Dónde centrar el mapa; introdúcelo como LAT,LON',
        ],
        'default_zoom' => [
            'label'       => 'Zoom predeterminado',
            'description' => 'Nivel de zoom inicial del mapa',
        ],
        'update_interval' => [
            'label'       => 'Intervalo de actualización',
            'description' => 'Con qué frecuencia actualiza sus datos el mapa en vivo',
        ],
    ],
    'map' => [
        'custom_style_api_key' => [
            'label'       => 'Clave API del estilo personalizado',
            'description' => 'Clave API que se aplica a las peticiones de teselas de la URL del estilo personalizado, si la necesita',
        ],
    ],
    'airports' => [
        'auto_airport_lookup' => [
            'label'       => 'Búsqueda automática de aeropuertos',
            'description' => 'Si un aeropuerto no está añadido, intentar buscarlo al añadir programaciones',
        ],
        'allow_unadded_airports' => [
            'label'       => 'Permitir aeropuertos no añadidos',
            'description' => 'Si se usa un aeropuerto no añadido, se busca y se añade',
        ],
        'default_ground_handling_cost' => [
            'label'       => 'Coste de asistencia en tierra predeterminado',
            'description' => 'Si un aeropuerto no tiene coste de asistencia en tierra, usar este valor por defecto',
        ],
        'default_jet_a_fuel_cost' => [
            'label'       => 'Coste predeterminado del combustible Jet A',
            'description' => 'Si un aeropuerto no tiene coste de combustible Jet A, usar este valor por defecto',
        ],
        'default_100ll_fuel_cost' => [
            'label'       => 'Coste predeterminado del combustible 100LL',
            'description' => 'Si un aeropuerto no tiene coste de combustible 100LL, usar este valor por defecto',
        ],
        'default_mogas_fuel_cost' => [
            'label'       => 'Coste predeterminado del combustible MOGAS',
            'description' => 'Si un aeropuerto no tiene coste de combustible MOGAS, usar este valor por defecto',
        ],
    ],
    'bids' => [
        'disable_flight_on_bid' => [
            'label'       => 'Bloquear el vuelo al reservarlo',
            'description' => 'Cuando un vuelo está reservado, nadie más puede reservarlo',
        ],
        'allow_multiple_bids' => [
            'label'       => 'Permitir varias reservas',
            'description' => 'Si se puede o no reservar varios vuelos',
        ],
        'expire_time' => [
            'label'       => 'Tiempo de caducidad',
            'description' => 'Número de horas tras las que caducan las reservas',
        ],
    ],
    'tours' => [
        'max_in_progress' => [
            'label'       => 'Máximo de tours en curso',
            'description' => 'Cuántos tours puede tener un piloto en curso a la vez. 0 para ilimitados',
        ],
        'aircraft_hold_days' => [
            'label'       => 'Bloqueo de aeronave (días)',
            'description' => 'Cuánto tiempo conserva un tour su aeronave sin actividad en ninguna etapa. 0 para que no venza nunca',
        ],
    ],
    'activity_feed' => [
        'remove_cancelled_pirep_entries' => [
            'label'       => 'Quitar los vuelos cancelados del muro',
            'description' => 'Cuando se cancela un PIREP, quitar todas sus entradas del muro de actividad',
        ],
        'public_permalinks' => [
            'label'       => 'Mostrar el muro de actividad a los invitados',
            'description' => 'Los invitados pueden ver la actividad de los perfiles de piloto y abrir los enlaces de las entradas. Las reservas nunca se muestran a los invitados',
        ],
        'guests_can_read_comments' => [
            'label'       => 'Mostrar los comentarios de PIREPs a los invitados',
            'description' => 'Los invitados pueden leer los comentarios de un PIREP. Solo los pilotos pueden publicar',
        ],
        'inbox_prune_days' => [
            'label'       => 'Conservar las notificaciones leídas (días)',
            'description' => 'Las notificaciones que un piloto ha leído se eliminan de su bandeja de entrada pasados estos días. Las no leídas se conservan. Con 0, las leídas se conservan para siempre',
        ],
    ],
    'flights' => [
        'default_load_factor' => [
            'label'       => 'Factor de ocupación',
            'description' => 'El factor de ocupación predeterminado de un vuelo, en porcentaje',
        ],
        'load_factor_variance' => [
            'label'       => 'Variación del factor de ocupación',
            'description' => 'Cuánto puede variar el factor de ocupación en cada vuelo',
        ],
        'use_cargo_load_factor' => [
            'label'       => 'Factor de ocupación de carga distinto',
            'description' => 'Si se activa, estos valores se usarán para las tarifas de carga',
        ],
        'default_cargo_load_factor' => [
            'label'       => 'Factor de ocupación de carga',
            'description' => 'El factor de ocupación de carga predeterminado de un vuelo, en porcentaje',
        ],
        'cargo_load_factor_variance' => [
            'label'       => 'Variación del factor de ocupación de carga',
            'description' => 'Cuánto puede variar el factor de ocupación de carga en cada vuelo',
        ],
    ],
    'operations' => [
        'restrict_aircraft_to_rank' => [
            'label'       => 'Restringir aeronaves por rango',
            'description' => 'Aeronaves restringidas según el rango del usuario',
        ],
        'restrict_aircraft_to_typerating' => [
            'label'       => 'Restringir aeronaves por habilitaciones de tipo',
            'description' => 'Aeronaves restringidas según las habilitaciones de tipo del usuario',
        ],
        'only_aircraft_at_dpt_airport' => [
            'label'       => 'Restringir aeronaves a la salida',
            'description' => 'Permitir solo las aeronaves que estén en el aeropuerto de salida',
        ],
        'only_company_aircraft' => [
            'label'       => 'Permitir solo aeronaves de la compañía',
            'description' => 'Si no hay subflotas asignadas a un vuelo, solo se usarán aeronaves de la compañía',
        ],
        'block_aircraft' => [
            'label'       => 'Bloquear la aeronave mientras está en uso',
            'description' => 'Si se activa, una aeronave solo puede estar en una reserva activa, un OFP de SimBrief y un vuelo/PIREP a la vez',
        ],
        'advanced_fuel' => [
            'label'       => 'Cálculos avanzados de combustible',
            'description' => 'Permite tener en cuenta el combustible restante en los gastos de combustible',
        ],
        'home_hubs_only' => [
            'label'       => 'Hubs como aeropuerto base',
            'description' => 'Los pilotos solo pueden elegir hubs como aeropuerto base',
        ],
        'only_flights_from_current' => [
            'label'       => 'Permitir solo vuelos desde la ubicación actual',
            'description' => 'Solo permite vuelos desde su ubicación actual',
        ],
        'only_show_flights_from_current' => [
            'label'       => 'Mostrar solo vuelos desde la ubicación actual',
            'description' => 'Solo muestra vuelos desde su ubicación actual',
        ],
        'hide_flights_outside_days' => [
            'label'       => 'Ocultar vuelos fuera de sus días',
            'description' => 'Ocultar y bloquear las reservas de vuelos que no operan hoy (UTC)',
        ],
    ],
    'simbrief' => [
        'api_key' => [
            'label'       => 'Clave API de SimBrief',
            'description' => 'Tu clave API de SimBrief',
        ],
        'only_bids' => [
            'label'       => 'Permitir solo para reservas',
            'description' => 'Solo permite crear briefings para vuelos reservados',
        ],
        'expire_hours' => [
            'label'       => 'Caducidad de SimBrief',
            'description' => 'Horas tras las que se eliminan los briefings sin usar',
        ],
        'noncharter_pax_weight' => [
            'label'       => 'Peso de pasajero (no chárter)',
            'description' => 'Peso del pasajero en vuelos no chárter sin equipaje (lbs)',
        ],
        'noncharter_baggage_weight' => [
            'label'       => 'Peso de equipaje (no chárter)',
            'description' => 'Peso del equipaje por pasajero en vuelos no chárter (lbs)',
        ],
        'charter_pax_weight' => [
            'label'       => 'Peso de pasajero (chárter)',
            'description' => 'Peso del pasajero en vuelos chárter sin equipaje (lbs)',
        ],
        'charter_baggage_weight' => [
            'label'       => 'Peso de equipaje (chárter)',
            'description' => 'Peso del equipaje por pasajero en vuelos chárter (lbs)',
        ],
        'callsign' => [
            'label'       => 'Usar indicativo ATC',
            'description' => 'Usar el identificador del piloto como indicativo ATC en SimBrief',
        ],
        'name_private' => [
            'label'       => 'Usar nombre privado en los OFPs',
            'description' => 'Usar el nombre de usuario privado como nombre del comandante en el OFP de SimBrief',
        ],
        'use_standard_weights' => [
            'label'       => 'Usar solo los pesos de phpVMS',
            'description' => 'Si se activa, solo se usarán los pesos de pasajeros y equipaje de phpVMS (en lugar de las definiciones del airframe)',
        ],
        'use_custom_airframes' => [
            'label'       => 'Usar solo airframes personalizados',
            'description' => 'Si se activa, en la planificación de vuelos solo aparecerán los airframes de phpVMS (en lugar de la lista combinada)',
        ],
    ],
    'pireps' => [
        'disable_manual' => [
            'label'       => 'Desactivar PIREPs manuales',
            'description' => 'Impide que los pilotos envíen PIREPs desde la web',
        ],
        'duplicate_check_time' => [
            'label'       => 'Margen para PIREPs duplicados',
            'description' => 'El tiempo en minutos en el que se buscan PIREPs duplicados',
        ],
        'tombstone_time' => [
            'label'       => 'Tiempo de expiración',
            'description' => 'Cuánto tiempo sobrevive un PIREP en curso que ha dejado de informar antes de cancelarse, en horas. Pon 0 para no cancelar nunca un PIREP por antigüedad',
        ],
        'delete_cancelled_hours' => [
            'label'       => 'Eliminar PIREPs cancelados',
            'description' => 'El tiempo en horas tras el que se elimina un PIREP cancelado. Pon 0 para conservarlos',
        ],
        'delete_rejected_hours' => [
            'label'       => 'Eliminar PIREPs rechazados',
            'description' => 'El tiempo en horas tras el que se elimina un PIREP rechazado. Pon 0 para conservarlos',
        ],
        'handle_diversion' => [
            'label'       => 'Gestionar desvíos de PIREPs',
            'description' => 'Gestiona los desvíos automáticamente (mueve los recursos y crea un vuelo de reposicionamiento)',
        ],
        'auto_accept_flagged' => [
            'label'       => 'Aceptar automáticamente los PIREPs marcados',
            'description' => 'Acepta automáticamente un PIREP marcado para revisión si el piloto o el rango lo permiten. Sigue marcado',
        ],
    ],
    'pilots' => [
        'id_length' => [
            'label'       => 'Longitud del Pilot ID',
            'description' => 'La longitud del ID de un piloto',
        ],
        'id_code' => [
            'label'       => 'Código del Pilot ID',
            'description' => 'Código ICAO fijo para los ID de piloto',
        ],
        'id_range_enabled' => [
            'label'       => 'Activar rango de Pilot ID',
            'description' => 'Limita los Pilot ID nuevos a un rango numérico',
        ],
        'id_range_start' => [
            'label'       => 'Número inicial del rango',
            'description' => 'El Pilot ID más bajo que se asigna cuando el rango está activado',
        ],
        'id_range_end' => [
            'label'       => 'Número final del rango',
            'description' => 'El Pilot ID más alto que se asigna cuando el rango está activado',
        ],
        'id_fill_gaps' => [
            'label'       => 'Rellenar huecos en los Pilot ID',
            'description' => 'Asigna el Pilot ID libre más bajo en lugar de incrementar siempre el más alto',
        ],
        'id_reuse_deleted' => [
            'label'       => 'Reutilizar Pilot ID (de usuarios eliminados)',
            'description' => 'Permite asignar a un piloto nuevo el ID de un piloto eliminado',
        ],
        'auto_accept' => [
            'label'       => 'Aceptar pilotos nuevos automáticamente',
            'description' => 'Acepta automáticamente a un piloto cuando se registra',
        ],
        'auto_leave_days' => [
            'label'       => 'Días para pasar a EN EXCEDENCIA',
            'description' => 'Pone automáticamente a un piloto en estado EN EXCEDENCIA tras N días sin actividad',
        ],
        'hide_inactive' => [
            'label'       => 'Ocultar pilotos inactivos',
            'description' => 'No mostrar los pilotos inactivos en la vista pública',
        ],
        'restrict_to_company' => [
            'label'       => 'Restringir los vuelos a la compañía',
            'description' => 'Restringe los vuelos a la aerolínea del usuario',
        ],
        'allow_transfer_hours' => [
            'label'       => 'Permitir horas transferidas',
            'description' => 'Permite indicar horas transferidas en la página de registro y mostrarlas en la página de perfil',
        ],
        'count_transfer_hours' => [
            'label'       => 'Contar las horas transferidas en los cálculos',
            'description' => 'Cuenta las horas transferidas en cálculos como los rangos y las horas totales',
        ],
    ],
    'notifications' => [
        'discord_public_route' => [
            'label'       => 'Ruta pública de Discord',
            'description' => 'Adónde se envían las notificaciones públicas: una URL de webhook de Discord o un ID de canal para publicar a través de tu bot (el ID de canal requiere que DISCORD_BOT_TOKEN esté definido)',
        ],
        'discord_private_route' => [
            'label'       => 'Ruta privada de Discord',
            'description' => 'Adónde se envían las notificaciones privadas (del personal): una URL de webhook de Discord o un ID de canal para publicar a través de tu bot (el ID de canal requiere que DISCORD_BOT_TOKEN esté definido)',
        ],
        'discord_color_success' => [
            'label'       => 'Color de Discord: éxito',
            'description' => 'Mensajes de PIREPs enviados, premios, cambios de rango, tours completados, finanzas mensuales, noticias y nuevos usuarios',
        ],
        'discord_color_warning' => [
            'label'       => 'Color de Discord: en curso',
            'description' => 'Mensajes de actualizaciones habituales del estado del vuelo',
        ],
        'discord_color_error' => [
            'label'       => 'Color de Discord: problema',
            'description' => 'Mensajes de desvíos, cancelaciones, pausas y emergencias',
        ],
        'discord_pirep_status' => [
            'label'       => 'Mensajes de PIREPs en Discord (público)',
            'description' => 'Mensajes de estado de PIREPs (solo se envían los eventos clave)',
        ],
        'mail_pirep_admin' => [
            'label'       => 'PIREP enviado (administrador)',
            'description' => 'Correos de PIREP enviado que se envían a los administradores',
        ],
        'mail_pirep_user_ack' => [
            'label'       => 'PIREP aceptado (piloto)',
            'description' => 'Correos de PIREP aceptado que se envían a los pilotos',
        ],
        'mail_pirep_user_rej' => [
            'label'       => 'PIREP rechazado (piloto)',
            'description' => 'Correos de PIREP rechazado que se envían a los pilotos',
        ],
        'mail_news' => [
            'label'       => 'Correos de noticias',
            'description' => 'Correos de noticias que se envían a todos los miembros',
        ],
        'discord_award_awarded' => [
            'label'       => 'Mensaje de premios en Discord (público)',
            'description' => 'Enviar una notificación de Discord cuando se premia a un usuario',
        ],
        'discord_user_rank_changed' => [
            'label'       => 'Cambio de rango en Discord (público)',
            'description' => 'Enviar una notificación de Discord cuando cambia el rango de un usuario',
        ],
        'discord_pirep_diverted' => [
            'label'       => 'PIREP desviado en Discord (público)',
            'description' => 'Enviar una notificación de Discord cuando se desvía un PIREP',
        ],
        'discord_pirep_filed' => [
            'label'       => 'Mensaje de PIREP enviado en Discord (público)',
            'description' => 'Enviar una notificación de Discord cuando se envía un PIREP',
        ],
        'discord_tour_completed' => [
            'label'       => 'Tour completado en Discord (público)',
            'description' => 'Enviar una notificación de Discord cuando un piloto completa un tour',
        ],
        'discord_news' => [
            'label'       => 'Noticias en Discord (público)',
            'description' => 'Enviar una notificación de Discord cuando se anuncia una noticia pública',
        ],
        'discord_user_registered' => [
            'label'       => 'Nuevo usuario en Discord (privado)',
            'description' => 'Enviar una notificación de Discord al canal del personal cuando un nuevo usuario se registra y verifica su correo',
        ],
        'discord_monthly_finances' => [
            'label'       => 'Finanzas mensuales en Discord (privado)',
            'description' => 'El día 1 de cada mes, enviar al canal del personal los ingresos, gastos y resultado de cada aerolínea del mes anterior',
        ],
    ],
    'fares' => [
        'auto_price' => [
            'label'       => 'Precios automáticos de tarifas',
            'description' => 'Calcula los precios de las tarifas de los PIREPs a partir de la distancia, la categoría de asiento y el tipo de aerolínea, en lugar de usar los precios configurados de tarifa/subflota/vuelo',
        ],
        'low_cost_multiplier' => [
            'label'       => 'Multiplicador de aerolínea de bajo coste',
            'description' => 'Multiplicador que se aplica al precio automático cuando la aerolínea del PIREP está marcada como de bajo coste',
        ],
    ],
    'cron' => [
        'random_id' => [
            'label'       => 'ID aleatorio de cron',
            'description' => '',
        ],
    ],
    'registry' => [
        'va_global_id' => [
            'label'       => 'ID global de la aerolínea virtual',
            'description' => '',
        ],
        'public_key' => [
            'label'       => 'Clave pública del registro',
            'description' => '',
        ],
    ],
    'branding' => [
        'brand_color' => [
            'label'       => 'Color de marca',
            'description' => '',
        ],
    ],
    'errors' => [
        'bid_expiry_negative' => 'La caducidad de las reservas no puede ser negativa.',
    ],
];
