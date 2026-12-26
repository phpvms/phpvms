<?php

declare(strict_types=1);

return [
    // Tabs and list controls
    'browse_registry' => 'Explorar o registro',
    'updates'         => 'Atualizações',
    'installed_tab'   => 'Instalados',
    'browse_tab'      => 'Explorar',
    'registry_tab'    => 'Registro',
    'all_categories'  => 'Todas as categorias',
    'search_addons'   => 'Buscar entre :count addons por nome ou publicador…',
    'no_addons_found' => 'Nenhum addon encontrado.',
    'select_an_addon' => 'Selecione um addon para ver os detalhes.',

    // Card grid, filters and peek
    'search_placeholder'     => 'Buscar por nome, publicador ou id…',
    'category'               => 'Categoria',
    'official_only'          => 'Somente oficiais',
    'badge_update'           => 'Atualização',
    'untested'               => 'Não testado',
    'no_installable_version' => 'O registro não lista nenhuma versão instalável.',
    'search_addons_short'    => 'Buscar addons',
    'any'                    => 'Qualquer',
    'sort_name'              => 'Nome A–Z',
    'details'                => 'Detalhes',
    'repository_link'        => 'Repositório',
    'compatibility'          => 'Compatibilidade',
    'compat_ok'              => 'Os requisitos são atendidos nesta instalação.',
    'publisher'              => 'Publicador',
    'license'                => 'Licença',
    'source'                 => 'Fonte',

    // Enable-state tabs within the active tab
    'state_all'      => 'Todos',
    'state_enabled'  => 'Ativados',
    'state_disabled' => 'Desativados',

    // Page header
    'heading'               => 'Addons',
    'metric_listed'         => 'Listados',
    'metric_updates'        => 'Atualização disponível|Atualizações disponíveis',
    'metric_disabled'       => 'Desativados',
    'check_updates'         => 'Verificar atualizações',
    'no_results_title'      => 'Nada corresponde a esses filtros',
    'no_results_hint'       => 'Limpe a busca ou escolha outra categoria para ver o restante do catálogo.',
    'nothing_selected'      => 'Escolha um addon',
    'nothing_selected_hint' => 'Escolha um da lista para ver o que ele requer, o que ele alterou e de onde veio.',

    // Detail register
    'official'         => 'Oficial',
    'official_hint'    => 'Addon oficial',
    'website'          => 'Site',
    'changelog'        => 'Changelog',
    'changelog_inline' => 'abre em um painel',
    'compatible'       => 'Compatível',
    'version'          => 'Versão',
    'released'         => 'Lançado',
    // Register labels. The lowercase `installed`/`latest`/`requires` keys
    // above are inline words in sentences; these are column headings.
    'label_installed' => 'Instalada',
    'label_latest'    => 'Mais recente',
    'label_requires'  => 'Requer',
    'label_size'      => 'Tamanho',
    'enable'          => 'Ativar',
    'disable'         => 'Desativar',
    'remove'          => 'Remover',
    'verify_note'     => 'Os downloads são conferidos com o SHA-256 do publicador e uma assinatura de :host antes de qualquer gravação em disco.',
    'showing_range'   => 'Mostrando :from–:to de :total',
    'previous'        => 'Anterior',
    'next'            => 'Próximo',

    // Sync status
    'not_synced'     => 'Registro ainda não sincronizado',
    'synced_when'    => 'Registro sincronizado :when',
    'showing_cached' => 'mostrando o cache',
    'refresh'        => 'atualizar',

    // Row and detail facts
    'by'               => 'por',
    'by_publisher'     => 'por :publisher',
    'installs'         => 'Instalações',
    'update_available' => 'atualização disponível',
    'installed'        => 'instalado',
    'disabled'         => 'desativado',
    'bundled'          => 'integrado ao phpVMS',
    'bundled_short'    => 'Integrado',
    'requires'         => 'requer',
    'latest'           => 'mais recente',
    'channel'          => 'canal',
    'releases'         => 'Versões',
    'repository'       => 'repositório',
    'verified_note'    => 'sha256 verificado · assinado por :host',

    // Actions, modal, notifications
    'install'                => 'Instalar',
    'update_to'              => 'Atualizar para v:version',
    'install_name'           => 'Instalar :name',
    'upload_zip'             => 'Enviar .zip',
    'addon_package'          => 'Pacote do addon',
    'run_migrations'         => 'Executar as migrações do banco de dados após a instalação',
    'requires_ok'            => 'requer :req ✓',
    'size'                   => 'tamanho :size',
    'verified_download'      => 'O download é verificado pela assinatura do registro e pelo sha256.',
    'addon_installed'        => 'Addon instalado',
    'install_failed'         => 'Falha na instalação',
    'enable_failed'          => 'Falha ao ativar',
    'disable_failed'         => 'Falha ao desativar',
    'install_queued'         => 'Instalação na fila',
    'install_running_bg'     => 'A instalação está sendo executada em segundo plano.',
    'queued'                 => 'Na fila…',
    'catalog_refreshed'      => 'Catálogo atualizado',
    'registry_unreachable'   => 'Não foi possível acessar o registro',
    'showing_cached_catalog' => 'Mostrando o último catálogo em cache.',

    'addon_deleted'              => 'Addon removido',
    'addon_disabled_not_removed' => 'Addon desativado, não removido',
    'addon_ships_with_phpvms'    => 'Este addon vem com o phpVMS, por isso os arquivos dele não podem ser removidos aqui. Ele foi desativado e continua listado, e os dados não foram alterados. Ele sairá quando você implantar uma versão do phpVMS que não o inclua mais.',

    // Install links (?install=author/package)
    'link_invalid'                  => 'Esse link de instalação não é válido',
    'link_invalid_body'             => 'Um addon é nomeado como autor/pacote.',
    'link_no_permission'            => 'Você não pode instalar addons',
    'link_no_permission_body'       => 'Peça a um administrador com permissão para editar addons.',
    'link_not_found'                => 'Addon não encontrado',
    'link_not_found_body'           => 'O catálogo do registro não lista :id.',
    'link_version_unavailable'      => 'Somente a versão atual pode ser instalada',
    'link_version_unavailable_body' => 'O registro oferece :name v:version, e não a versão do link.',

    // Install job: progress steps, notifications and failures
    'requesting_download'    => 'Solicitando um download ao registro…',
    'installing'             => 'Instalando…',
    'updating'               => 'Atualizando…',
    'running_migrations'     => 'Executando as migrações…',
    'installed_done'         => 'Instalado.',
    'addon_ready'            => ':name está pronto.',
    'addon_install_failed'   => 'Falha na instalação do addon',
    'migration_failed'       => 'Falha na migração: :error',
    'registry_incomplete'    => 'A resposta do registro veio incompleta.',
    'registry_other_addon'   => 'O registro respondeu sobre um addon diferente.',
    'registry_other_version' => 'O registro respondeu sobre uma versão diferente.',
    'registry_expired'       => 'A resposta do registro expirou.',
    'release_unavailable'    => 'Esta versão não está mais disponível (pode ter sido retirada).',
    'release_not_ready'      => 'Esta versão ainda não está pronta para download — tente novamente em breve.',
    'mint_failed'            => 'O registro não conseguiu gerar um download (HTTP :status).',

    // Compatibility
    'requires_list'   => 'requer :requirements',
    'requires_php'    => 'php ≥ :required — você usa :current',
    'requires_phpvms' => 'phpvms ≥ :required — você usa :current',
];
