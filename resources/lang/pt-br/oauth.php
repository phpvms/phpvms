<?php

declare(strict_types=1);

return [
    // Admin OAuth client resource
    'client'                  => 'Cliente OAuth',
    'clients'                 => 'Clientes OAuth',
    'client_name'             => 'Nome',
    'client_type'             => 'Tipo de cliente',
    'client_type_hint'        => 'Authorization Code é para aplicativos de terceiros com um segredo; PKCE é para aplicativos públicos (mobile/SPA) sem segredo; Client Credentials é para acesso máquina a máquina.',
    'type_authorization_code' => 'Authorization Code (confidencial)',
    'type_pkce'               => 'Authorization Code + PKCE (público)',
    'type_client_credentials' => 'Client Credentials (máquina a máquina)',
    'redirect_uris'           => 'URIs de redirecionamento',
    'redirect_uris_hint'      => 'Para onde os usuários são enviados de volta após autorizar. Pressione Enter para adicionar cada URI.',
    'grant_types'             => 'Tipos de concessão',
    'confidential'            => 'Confidencial',
    'public_pkce'             => 'Público (PKCE)',
    'revoked'                 => 'Revogado',
    'revoked_hint'            => 'Clientes revogados não podem mais ser usados para obter ou usar tokens.',
    'rotate_secret'           => 'Trocar segredo',
    'rotate_secret_confirm'   => 'Isso gera um novo segredo e invalida imediatamente o atual. Qualquer aplicativo que use o segredo antigo deixará de funcionar até ser atualizado.',
    'secret_created_title'    => 'Segredo do cliente — copie agora',
    'secret_rotated_title'    => 'Novo segredo do cliente — copie agora',
    'secret_created_body'     => 'ID do cliente: :id — Segredo: :secret. Este segredo é armazenado em forma de hash e não será exibido novamente.',

    // User Connections UI
    'connections'                 => 'Conexões',
    'connections_intro'           => 'Gerencie os aplicativos e tokens que podem acessar a API em seu nome.',
    'authorized_apps'             => 'Aplicativos autorizados',
    'authorize_request'           => ':client está pedindo permissão para acessar sua conta.',
    'no_authorized_apps'          => 'Você não autorizou nenhum aplicativo.',
    'revoke'                      => 'Revogar',
    'confirm_revoke_token'        => 'Revogar este token?',
    'confirm_revoke_connection'   => 'Revogar este aplicativo?',
    'scopes'                      => 'Escopos',
    'personal_access_tokens'      => 'Tokens de acesso pessoal',
    'personal_access_tokens_hint' => 'Crie um token para usar a API a partir de seus próprios scripts ou cliente ACARS. Escolha apenas os escopos necessários.',
    'create_token'                => 'Criar token',
    'token_name'                  => 'Nome do token',
    'no_tokens'                   => 'Você não criou nenhum token de acesso pessoal.',
    'token_created_title'         => 'Seu novo token de acesso pessoal',
    'token_created_body'          => 'Copie agora — ele não será exibido novamente.',
    'created'                     => 'Criado',
    'expires'                     => 'Expira',
    'select_scopes'               => 'Selecionar escopos',

    // Device code sign-in
    'device_title'          => 'Entrar em um aplicativo',
    'device_intro'          => 'Digite o código mostrado pelo seu aplicativo.',
    'device_code_invalid'   => 'Este código está errado ou expirou. Inicie o acesso novamente no seu aplicativo.',
    'device_compare'        => 'Confira se este código é igual ao código em :client. Confirme somente se você mesmo iniciou este acesso.',
    'device_approved_title' => 'Acesso permitido',
    'device_denied_title'   => 'Acesso negado',
    'device_return'         => 'Você pode voltar ao seu aplicativo.',

    // Legacy api key section
    'legacy_key_deprecated' => 'A chave API está sendo substituída por tokens de acesso pessoal com escopos. Prefira criar um token de acesso pessoal acima.',
    'scope'                 => [
        'all'            => 'Acesso total a toda a API',
        'airlines_read'  => 'Ler companhias',
        'airports_read'  => 'Ler aeroportos',
        'assets_read'    => 'Ler arquivos privados (sons, pinturas e afins)',
        'fleet_read'     => 'Ler frota e aeronaves',
        'flights_read'   => 'Ler voos, programações e briefings',
        'pireps_read'    => 'Ler seus PIREPs e os detalhes deles',
        'pireps_write'   => 'Enviar e atualizar PIREPs e enviar dados ACARS',
        'user_read'      => 'Ler seu perfil, frota e PIREPs',
        'bids_write'     => 'Criar e remover reservas de voos',
        'settings_write' => 'Atualizar as configurações da sua conta',
    ],
];
