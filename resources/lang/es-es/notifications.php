<?php

declare(strict_types=1);

return [
    'discord' => [
        /*
         * Broadcast announcements address a Discord channel rather than a
         * request, so these resolve against the application locale.
         */
        'fields' => [
            'dep_airport'  => 'Aer. salida',
            'arr_airport'  => 'Aer. llegada',
            'equipment'    => 'Equipo',
            'flight_time'  => 'Tiempo de vuelo',
            'distance'     => 'Distancia',
            'landing_rate' => 'Tasa de aterrizaje',
            'legs'         => 'Etapas',
        ],

        'pirep_filed'        => 'Vuelo :ident enviado',
        'pirep_filed_status' => 'Vuelo :ident :verb',
        'pirep_diverted'     => 'Vuelo :ident desviado',

        'diverted' => [
            'pilot_in_command'   => 'Comandante: :pilot',
            'flight_no'          => 'Vuelo n.º',
            'orig'               => 'Orig.',
            'dest'               => 'Dest.',
            'equipment'          => 'Equipo',
            'diverted'           => 'Desviado',
            'reason'             => 'Motivo',
            'not_reported'       => 'No indicado',
            'reason_crashed'     => 'Estrellado cerca de :airport',
            'reason_operational' => 'Operativo',
        ],
        'flight_by'             => 'Vuelo de :mention',
        'award_received'        => 'Ha recibido el premio :award',
        'awarded_to'            => 'Concedido a :mention',
        'rank_changed'          => 'Cambio de rango :rank',
        'rank_changed_for'      => 'Cambio de rango de :mention',
        'news'                  => 'Noticias: :subject',
        'read_more'             => 'Leer más',
        'user_registered'       => 'Nuevo usuario registrado: :ident',
        'tour_completed'        => 'Ha completado el tour :tour',
        'tour_completed_by'     => 'Volado por :mention',
        'monthly_finances'      => 'Finanzas de :month',
        'monthly_finances_line' => '**:airline** (:currency): ingresos :credits, gastos :debits, resultado **:net**',

        /*
         * Verbs completing "Flight <ident> ...", keyed by PirepPhase value.
         */
        'status' => [
            'INI' => 'está iniciado',
            'SCH' => 'está programado',
            'BST' => 'está embarcando',
            'RDT' => 'está listo para empezar',
            'PBT' => 'está en pushback',
            'OFB' => 'ha salido',
            'DIR' => 'está listo para el deshielo',
            'DIC' => 'está en deshielo',
            'GRT' => 'regresa a plataforma',
            'TXI' => 'está rodando',
            'TOF' => 'ha despegado',
            'ICL' => 'en ascenso inicial',
            'TKO' => 'está en ruta',
            'ENR' => 'está en ruta',
            'DV'  => 'se ha desviado',
            'TEN' => 'en aproximación',
            'APR' => 'en aproximación',
            'FIN' => 'en aproximación final',
            'LDG' => 'está aterrizando',
            'LAN' => 'ha aterrizado',
            'ONB' => 'ha llegado',
            'ARR' => 'ha llegado',
            'DX'  => 'se ha cancelado',
            'PSD' => 'está en pausa',
            'EMG' => 'en descenso de emergencia',
        ],
    ],
    'mail' => [
        'thanks'         => 'Gracias,',
        'pirep_accepted' => [
            'title'   => '¡PIREP aceptado!',
            'body'    => 'Tu PIREP ha sido aceptado',
            'subject' => '¡PIREP aceptado!',
        ],
        'pirep_rejected' => [
            'title'   => '¡PIREP rechazado!',
            'body'    => 'Tu PIREP ha sido rechazado',
            'subject' => '¡PIREP rechazado!',
        ],
        'invite' => [
            'title'   => '¡Te han invitado a unirte a :app!',
            'body'    => 'Puedes usar el siguiente enlace para registrar una cuenta con esta dirección de correo.',
            'button'  => 'Regístrate ahora',
            'subject' => 'Te han invitado a unirte a :app',
        ],
        'management'        => 'La dirección de :app',
        'new_login_details' => [
            'intro'          => 'Estos son tus nuevos datos de acceso a :app:',
            'do_not_share'   => '¡No compartas esta información con nadie!',
            'email'          => 'Correo electrónico:',
            'password'       => 'Contraseña temporal:',
            'ready'          => 'Tu cuenta ya está lista para usarse.',
            'reset_password' => 'Al iniciar sesión por primera vez, restablece tu contraseña.',
            'button'         => 'Iniciar sesión y restablecer contraseña',
        ],
        'thanks_for_signing_up' => '¡Gracias por registrarte, :name!',
        'user_pending'          => [
            'body'    => '¡Te avisaremos en cuanto se apruebe tu cuenta!',
            'subject' => 'Tu registro está pendiente',
        ],
        'user_registered' => [
            'body'    => 'Tu cuenta está lista para usarse.',
            'button'  => '¡Visita tu cuenta ahora!',
            'subject' => '¡Bienvenido a :app!',
        ],
        'user_rejected' => [
            'title'   => 'Hola :name,',
            'body'    => 'Se ha denegado tu registro en nuestra aerolínea. Si tienes alguna duda, contacta con un administrador.',
            'subject' => 'Tu registro ha sido denegado',
        ],
        'pilot_id_range' => [
            'title'    => 'Uso del rango de Pilot ID',
            'capacity' => 'El rango de Pilot ID configurado (:start-:end) está al :percent% de su capacidad.',
            'in_use'   => 'Se están usando :taken de :total Pilot ID.',
            'subject'  => 'Uso del rango de Pilot ID al :percent%',
        ],
        'pirep_submitted' => [
            'title'   => 'Nuevo PIREP enviado',
            'body'    => ':pilot ha enviado un nuevo PIREP',
            'subject' => 'Nuevo PIREP enviado',
        ],
        'admin_user_registered' => [
            'title'   => '¡Se ha registrado un nuevo usuario!',
            'name'    => 'Nombre: :name!',
            'email'   => 'Correo: :email',
            'state'   => 'Situación: :state',
            'subject' => 'Se ha registrado un nuevo usuario',
        ],
        'admin_user_leave' => [
            'title'            => 'Un piloto está de baja',
            'pilot'            => 'Piloto: :pilot',
            'last_pirep'       => 'Último PIREP: :date',
            'no_pirep'         => 'Todavía no hay ningún PIREP',
            'last_login'       => 'Último inicio de sesión: :date',
            'never_signed_in'  => 'Nunca ha iniciado sesión',
            'view_pilot'       => 'Ver piloto',
            'subject'          => 'Un piloto ha sido marcado como de baja',
            'returned_title'   => 'Un piloto ha vuelto de su baja',
            'returned_subject' => 'Un piloto ha vuelto de su baja',
        ],
    ],
    'email_failure' => [
        'title'          => 'Ha fallado el envío del correo',
        'body'           => 'Ha fallado el envío del correo: :error',
        'body_recipient' => 'Ha fallado el correo a :recipient: :error',
    ],
    'journal_currency' => [
        'updated'      => 'Monedas de los diarios actualizadas',
        'updated_body' => 'Los diarios y las transacciones están ahora en :currency.',
        'failed'       => 'Ha fallado la actualización de la moneda de los diarios',
    ],
    'addons' => [
        'v7_skipped'      => 'Se han omitido módulos de phpvms 7',
        'v7_skipped_body' => 'Estos módulos necesitan una versión para 8.x y no se cargan: :modules. Sus archivos y datos se conservan.',
        'disabled'        => 'El complemento ":name" se ha desactivado',
        'disabled_body'   => ':source ha fallado: :error Corrige el complemento y vuelve a activarlo.',
    ],
    'pilot_id_range' => [
        'title' => 'Uso del rango de Pilot ID al :percent%',
        'body'  => 'Se están usando :taken de :total Pilot ID (rango :start-:end).',
    ],
];
