<?php

declare(strict_types=1);

return [
    'discord' => [
        /*
         * Broadcast announcements address a Discord channel rather than a
         * request, so these resolve against the application locale.
         */
        'fields' => [
            'dep_airport'  => 'Aerop. de saída',
            'arr_airport'  => 'Aerop. de chegada',
            'equipment'    => 'Equipamento',
            'flight_time'  => 'Tempo de voo',
            'distance'     => 'Distância',
            'landing_rate' => 'Taxa de pouso',
            'legs'         => 'Etapas',
        ],

        'pirep_filed'        => 'Voo :ident enviado',
        'pirep_filed_status' => 'Voo :ident :verb',
        'pirep_diverted'     => 'Voo :ident alternado',

        'diverted' => [
            'pilot_in_command'   => 'Piloto em comando: :pilot',
            'flight_no'          => 'Voo nº',
            'orig'               => 'Orig.',
            'dest'               => 'Dest.',
            'equipment'          => 'Equipamento',
            'diverted'           => 'Alternado',
            'reason'             => 'Motivo',
            'not_reported'       => 'Não informado',
            'reason_crashed'     => 'Acidentou-se perto de :airport',
            'reason_operational' => 'Operacional',
        ],
        'flight_by'             => 'Voo de :mention',
        'award_received'        => 'Prêmio :award recebido',
        'awarded_to'            => 'Concedido a :mention',
        'rank_changed'          => 'Patente alterada :rank',
        'rank_changed_for'      => 'Patente alterada para :mention',
        'news'                  => 'Notícias: :subject',
        'read_more'             => 'Leia mais',
        'user_registered'       => 'Novo usuário registrado: :ident',
        'tour_completed'        => 'Tour :tour concluído',
        'tour_completed_by'     => 'Voado por :mention',
        'monthly_finances'      => 'Finanças de :month',
        'monthly_finances_line' => '**:airline** (:currency): receitas :credits, despesas :debits, resultado **:net**',

        /*
         * Verbs completing "Flight <ident> ...", keyed by PirepPhase value.
         */
        'status' => [
            'INI' => 'foi inicializado',
            'SCH' => 'está programado',
            'BST' => 'está embarcando',
            'RDT' => 'está pronto para o acionamento',
            'PBT' => 'está em pushback',
            'OFB' => 'partiu',
            'DIR' => 'está pronto para o degelo',
            'DIC' => 'está em degelo',
            'GRT' => 'em retorno ao solo',
            'TXI' => 'está taxiando',
            'TOF' => 'decolou',
            'ICL' => 'em subida inicial',
            'TKO' => 'está em rota',
            'ENR' => 'está em rota',
            'DV'  => 'foi para o alternativo',
            'TEN' => 'em aproximação',
            'APR' => 'em aproximação',
            'FIN' => 'em aproximação final',
            'LDG' => 'está pousando',
            'LAN' => 'pousou',
            'ONB' => 'chegou',
            'ARR' => 'chegou',
            'DX'  => 'foi cancelado',
            'PSD' => 'está em pausa',
            'EMG' => 'em descida de emergência',
        ],
    ],
    'mail' => [
        'thanks'         => 'Obrigado,',
        'pirep_accepted' => [
            'title'   => 'PIREP aceito!',
            'body'    => 'Seu PIREP foi aceito',
            'subject' => 'PIREP aceito!',
        ],
        'pirep_rejected' => [
            'title'   => 'PIREP rejeitado!',
            'body'    => 'Seu PIREP foi rejeitado',
            'subject' => 'PIREP rejeitado!',
        ],
        'invite' => [
            'title'   => 'Você foi convidado a participar de :app!',
            'body'    => 'Você pode usar o link abaixo para registrar uma conta com este endereço de email.',
            'button'  => 'Registre-se agora',
            'subject' => 'Você foi convidado a participar de :app',
        ],
        'management'        => 'Administração, :app',
        'new_login_details' => [
            'intro'          => 'Seguem seus novos dados de acesso ao :app:',
            'do_not_share'   => 'Não compartilhe estas informações com ninguém!',
            'email'          => 'Endereço de E-mail:',
            'password'       => 'Senha temporária:',
            'ready'          => 'Sua conta está pronta para uso.',
            'reset_password' => 'No primeiro acesso, redefina sua senha.',
            'button'         => 'Entrar e redefinir senha',
        ],
        'thanks_for_signing_up' => 'Obrigado por se registrar, :name!',
        'user_pending'          => [
            'body'    => 'Você será avisado assim que sua conta for aprovada!',
            'subject' => 'Seu registro está pendente',
        ],
        'user_registered' => [
            'body'    => 'Sua conta está pronta para uso.',
            'button'  => 'Acesse sua conta agora!',
            'subject' => 'Bem-vindo ao :app!',
        ],
        'user_rejected' => [
            'title'   => 'Olá :name,',
            'body'    => 'Seu registro na nossa companhia aérea foi negado. Entre em contato com um administrador se tiver dúvidas.',
            'subject' => 'Seu registro foi negado',
        ],
        'pilot_id_range' => [
            'title'    => 'Utilização da faixa de ids de piloto',
            'capacity' => 'A faixa de ids de piloto configurada (:start-:end) está com :percent% da capacidade ocupada.',
            'in_use'   => ':taken de :total ids de piloto estão em uso.',
            'subject'  => 'Utilização da faixa de ids de piloto em :percent%',
        ],
        'pirep_submitted' => [
            'title'   => 'Novo PIREP enviado',
            'body'    => 'Um novo PIREP foi enviado por :pilot',
            'subject' => 'Novo PIREP enviado',
        ],
        'admin_user_registered' => [
            'title'   => 'Um novo usuário se registrou!',
            'name'    => 'Nome: :name!',
            'email'   => 'Email: :email',
            'state'   => 'Estado: :state',
            'subject' => 'Um novo usuário se registrou',
        ],
        'admin_user_leave' => [
            'title'            => 'Um piloto está de licença',
            'pilot'            => 'Piloto: :pilot',
            'last_pirep'       => 'Último PIREP: :date',
            'no_pirep'         => 'Nenhum PIREP ainda',
            'last_login'       => 'Último acesso: :date',
            'never_signed_in'  => 'Nunca acessou',
            'view_pilot'       => 'Ver piloto',
            'subject'          => 'Um piloto foi marcado como de licença',
            'returned_title'   => 'Um piloto voltou da licença',
            'returned_subject' => 'Um piloto voltou da licença',
        ],
    ],
    'email_failure' => [
        'title'          => 'Falha no envio de email',
        'body'           => 'Falha no envio de email: :error',
        'body_recipient' => 'Falha no email para :recipient: :error',
    ],
    'journal_currency' => [
        'updated'      => 'Moedas dos livros atualizadas',
        'updated_body' => 'Os livros e as transações agora estão em :currency.',
        'failed'       => 'Falha na atualização da moeda dos livros',
    ],
    'addons' => [
        'v7_skipped'      => 'Módulos do phpvms 7 foram ignorados',
        'v7_skipped_body' => 'Estes módulos precisam de uma versão 8.x e não foram carregados: :modules. Os arquivos e dados deles foram mantidos.',
        'disabled'        => 'O addon ":name" foi desativado',
        'disabled_body'   => 'Falha em :source: :error Corrija o addon e ative-o novamente.',
    ],
    'pilot_id_range' => [
        'title' => 'Utilização da faixa de ids de piloto em :percent%',
        'body'  => ':taken de :total ids de piloto estão em uso (faixa :start-:end).',
    ],
];
