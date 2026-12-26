<?php

declare(strict_types=1);

/*
 * Two-factor authentication and passkeys: the sign-in pages and the profile's Security section.
 */
return [
    'title'             => 'Segurança',
    'description'       => 'Autenticação de dois fatores e passkeys',
    'confirm_to_manage' => 'Confirme sua senha para alterar a autenticação de dois fatores ou as passkeys.',
    'manage'            => 'Gerenciar',

    'two_factor' => [
        'title'               => 'Autenticação de dois fatores',
        'description'         => 'Pede um código de um aplicativo autenticador sempre que você entra com sua senha.',
        'on'                  => 'Ativada',
        'off'                 => 'Desativada',
        'enable'              => 'Ativar',
        'disable'             => 'Desativar',
        'setup'               => 'Escaneie este QR code com seu aplicativo autenticador, ou digite a chave de configuração, e depois informe o código de 6 dígitos que ele mostrar.',
        'setup_key'           => 'Chave de configuração',
        'code'                => 'Código de autenticação',
        'confirm'             => 'Confirmar',
        'cancel'              => 'Cancelar',
        'recovery_codes'      => 'Códigos de recuperação',
        'recovery_codes_help' => 'Guarde estes códigos em um lugar seguro. Cada um permite entrar uma única vez caso você perca o aplicativo autenticador.',
        'regenerate'          => 'Novos códigos de recuperação',
        'unavailable'         => 'A autenticação de dois fatores não está disponível neste site.',
    ],

    'passkeys' => [
        'title'            => 'Passkeys',
        'description'      => 'Entre com sua impressão digital, rosto ou PIN do dispositivo em vez da senha.',
        'sign_in'          => 'Entrar com uma passkey',
        'name'             => 'Nome da passkey',
        'name_placeholder' => 'ex.: MacBook, iPhone',
        'add'              => 'Adicionar passkey',
        'remove'           => 'Remover',
        'none'             => 'Nenhuma passkey ainda.',
        'added_on'         => 'Adicionada em :date',
        'last_used'        => 'usada pela última vez em :date',
        'failed'           => 'Não foi possível usar a passkey. Tente novamente.',
        'unsupported'      => 'Este navegador não oferece suporte a passkeys.',
    ],

    'challenge' => [
        'title'             => 'Autenticação de dois fatores',
        'code_help'         => 'Digite o código de 6 dígitos do seu aplicativo autenticador.',
        'recovery_help'     => 'Digite um dos seus códigos de recuperação.',
        'recovery_code'     => 'Código de recuperação',
        'use_recovery_code' => 'Usar um código de recuperação',
        'use_code'          => 'Usar um código de autenticação',
        'submit'            => 'Entrar',
    ],

    'confirm_password' => [
        'title'        => 'Confirme sua senha',
        'description'  => 'Esta é uma área segura. Confirme sua senha para continuar.',
        'submit'       => 'Confirmar',
        'with_passkey' => 'Confirmar com uma passkey',
    ],

    // Keyed by the `status` Fortify and Passkeys flash after a form post.
    'status' => [
        'two-factor-authentication-enabled'   => 'Conclua a configuração da autenticação de dois fatores abaixo.',
        'two-factor-authentication-confirmed' => 'A autenticação de dois fatores está ativada. Salve seus códigos de recuperação.',
        'two-factor-authentication-disabled'  => 'A autenticação de dois fatores está desativada.',
        'recovery-codes-generated'            => 'Novos códigos de recuperação criados. Os antigos não funcionam mais.',
        'passkey-added'                       => 'Passkey adicionada.',
        'passkey-deleted'                     => 'Passkey removida.',
    ],
];
