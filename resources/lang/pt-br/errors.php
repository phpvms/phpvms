<?php

declare(strict_types=1);

return [
    401 => [
        'title'   => 'Acesso não autorizado',
        'message' => 'Bem, isso é embaraçoso, você não está autorizado a acessar ou executar esta função. Clique <a href=":link">aqui</a> para voltar a pagina inicial.',
    ],
    404 => [
        'title'     => 'Pagina não encontrada',
        'message'   => 'Bem, isso é embaraçoso, a página que você solicitou não existe. Clique <a href=":link">aqui</a> para voltar a pagina inicial.',
        'not_exist' => 'A página que você solicitou não existe.',
    ],
    500 => [
        'title'   => 'Erro no servidor',
        'message' => 'Algo deu errado do nosso lado. Se você é piloto, informe ao webmaster o que fez para chegar até aqui.',
    ],
    503 => [
        'title'   => 'Erro Interno',
        'message' => 'Um erro ocorreu',
    ],
    'addon_process' => [
        'timeout' => 'A atualização não terminou em :seconds segundos.',
        'killed'  => 'O servidor encerrou o processo PHP (sinal :signal). O servidor pode estar sem memória.',
        'stopped' => 'O processo PHP terminou com o código :code.',
    ],
    'database_unreachable' => [
        'title'   => 'Temporariamente indisponível',
        'message' => 'Este site está fora do ar no momento. Tente novamente em breve.',
    ],
    'not_installed' => [
        'title'   => 'Ainda não configurado',
        'message' => 'O phpvms ainda não está configurado. Se você administra este site, abra o instalador para concluir a configuração.',
        'link'    => 'Abrir o instalador',
    ],
    'not_authorized'         => 'Bem, isso é embaraçoso, você não está autorizado a acessar ou executar esta função.',
    'go_home'                => 'Ir para o início',
    'go_back'                => 'Voltar',
    'page_missing'           => 'Bem, isso é embaraçoso, a página que você solicitou não existe.',
    'inform_webmaster'       => 'Se você é um usuário comum, informe este erro ao seu webmaster, com os passos que levaram a ele.',
    'for_administrators'     => 'Para administradores:',
    'check_logs'             => 'Consulte os logs do Laravel para ver os detalhes do erro',
    'enable_debug'           => 'Ative :setting no arquivo de ambiente e acesse esta página novamente',
    'disable_debug'          => 'Depois de ativar :setting, por motivos de segurança, lembre-se de desativar quando terminar.',
    'once_more_information'  => 'Quando tiver mais informações:',
    'ask_for_help'           => 'Peça ajuda informando todos os detalhes necessários',
    'resolve_yourself'       => 'Tente resolver o problema por conta própria, se possível',
    'screenshot_notice'      => 'Compartilhar uma captura de tela desta página não vai ajudar. Inclua informações detalhadas.',
    'docs_link'              => 'Documentação do phpVMS | Como obter ajuda',
    'maintenance_page_title' => 'Manutenção do servidor',
    'maintenance_title'      => 'Voltamos já!',
    'maintenance_message'    => 'Nosso servidor está em manutenção no momento, estaremos online novamente em breve. Agradecemos a paciência!',
    'page_forbidden'         => 'Você não tem permissão para acessar esta página.',
    'action_unavailable'     => 'Esta ação não está disponível no momento.',
];
