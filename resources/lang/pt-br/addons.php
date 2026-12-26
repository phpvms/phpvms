<?php

declare(strict_types=1);

return [
    'errors' => [
        'already_installed'    => 'Addon já instalado: :name',
        'not_installed'        => 'Addon não instalado: :name',
        'older_version'        => 'A versão :version é mais antiga que a instalada :installed.',
        'update_active_theme'  => 'Esta atualização renomeia ou remove o tema ativo ":theme". Selecione outro tema primeiro.',
        'active_theme_disable' => 'O tema ":theme" é o tema ativo e não pode ser desativado. Selecione outro tema primeiro.',
        'active_theme_delete'  => 'O tema ":theme" é o tema ativo e não pode ser excluído. Selecione outro tema primeiro.',
        'other_addon'          => 'O pacote contém o addon ":actual", e não ":expected".',
        'invalid_name'         => 'Nome de addon inválido: :name',
        'invalid_theme_name'   => 'Nome de tema inválido: ":name". Use letras, dígitos, "-" e "_".',
        'theme_exists'         => 'Já existe um tema chamado ":name".',
        'bundled_delete'       => 'O addon ":name" é integrado ao phpVMS e não pode ser excluído.',
        'bundled_disable'      => 'O addon ":name" é integrado ao phpVMS e não pode ser desativado.',
        'update_failed'        => 'Falha na atualização: :error',
    ],
];
