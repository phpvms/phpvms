<?php

declare(strict_types=1);

return [
    // Tabs and list controls
    'browse_registry' => 'Explorar el registro',
    'updates'         => 'Actualizaciones',
    'installed_tab'   => 'Instalados',
    'browse_tab'      => 'Explorar',
    'registry_tab'    => 'Registro',
    'all_categories'  => 'Todas las categorías',
    'search_addons'   => 'Busca entre :count complementos por nombre o editor…',
    'no_addons_found' => 'No se han encontrado complementos.',
    'select_an_addon' => 'Selecciona un complemento para ver sus detalles.',

    // Card grid, filters and peek
    'search_placeholder'     => 'Buscar por nombre, editor o ID…',
    'category'               => 'Categoría',
    'official_only'          => 'Solo oficiales',
    'badge_update'           => 'Actualización',
    'untested'               => 'Sin probar',
    'no_installable_version' => 'El registro no ofrece ninguna versión instalable.',
    'search_addons_short'    => 'Buscar complementos',
    'any'                    => 'Cualquiera',
    'sort_name'              => 'Nombre A–Z',
    'details'                => 'Detalles',
    'repository_link'        => 'Repositorio',
    'compatibility'          => 'Compatibilidad',
    'compat_ok'              => 'Sus requisitos se cumplen en esta instalación.',
    'publisher'              => 'Editor',
    'license'                => 'Licencia',
    'source'                 => 'Código fuente',

    // Enable-state tabs within the active tab
    'state_all'      => 'Todos',
    'state_enabled'  => 'Activados',
    'state_disabled' => 'Desactivados',

    // Page header
    'heading'               => 'Complementos',
    'metric_listed'         => 'Listados',
    'metric_updates'        => 'Actualización disponible|Actualizaciones disponibles',
    'metric_disabled'       => 'Desactivados',
    'check_updates'         => 'Buscar actualizaciones',
    'no_results_title'      => 'Nada coincide con esos filtros',
    'no_results_hint'       => 'Borra la búsqueda o elige otra categoría para ver el resto del catálogo.',
    'nothing_selected'      => 'Elige un complemento',
    'nothing_selected_hint' => 'Elige uno de la lista para ver qué requiere, qué ha cambiado y de dónde procede.',

    // Detail register
    'official'         => 'Oficial',
    'official_hint'    => 'Complemento oficial',
    'website'          => 'Sitio web',
    'changelog'        => 'Registro de cambios',
    'changelog_inline' => 'se abre en un panel',
    'compatible'       => 'Compatible',
    'version'          => 'Versión',
    'released'         => 'Publicado',
    // Register labels. The lowercase `installed`/`latest`/`requires` keys
    // above are inline words in sentences; these are column headings.
    'label_installed' => 'Instalada',
    'label_latest'    => 'Más reciente',
    'label_requires'  => 'Requiere',
    'label_size'      => 'Tamaño',
    'enable'          => 'Activar',
    'disable'         => 'Desactivar',
    'remove'          => 'Quitar',
    'verify_note'     => 'Las descargas se comprueban con el SHA-256 del editor y una firma de :host antes de escribir nada en disco.',
    'showing_range'   => 'Mostrando :from–:to de :total',
    'previous'        => 'Anterior',
    'next'            => 'Siguiente',

    // Sync status
    'not_synced'     => 'Registro aún sin sincronizar',
    'synced_when'    => 'Registro sincronizado :when',
    'showing_cached' => 'mostrando la copia en caché',
    'refresh'        => 'actualizar',

    // Row and detail facts
    'by'               => 'de',
    'by_publisher'     => 'de :publisher',
    'installs'         => 'Instalaciones',
    'update_available' => 'actualización disponible',
    'installed'        => 'instalado',
    'disabled'         => 'desactivado',
    'bundled'          => 'incluido con phpVMS',
    'bundled_short'    => 'Incluido',
    'requires'         => 'requiere',
    'latest'           => 'más reciente',
    'channel'          => 'canal',
    'releases'         => 'Versiones',
    'repository'       => 'repositorio',
    'verified_note'    => 'sha256 verificado · firmado por :host',

    // Actions, modal, notifications
    'install'                => 'Instalar',
    'update_to'              => 'Actualizar a v:version',
    'install_name'           => 'Instalar :name',
    'upload_zip'             => 'Subir .zip',
    'addon_package'          => 'Paquete del complemento',
    'run_migrations'         => 'Ejecutar las migraciones de base de datos tras la instalación',
    'requires_ok'            => 'requiere :req ✓',
    'size'                   => 'tamaño :size',
    'verified_download'      => 'La descarga se verifica con la firma del registro y sha256.',
    'addon_installed'        => 'Complemento instalado',
    'install_failed'         => 'La instalación ha fallado',
    'enable_failed'          => 'La activación ha fallado',
    'disable_failed'         => 'La desactivación ha fallado',
    'install_queued'         => 'Instalación en cola',
    'install_running_bg'     => 'La instalación se está ejecutando en segundo plano.',
    'queued'                 => 'En cola…',
    'catalog_refreshed'      => 'Catálogo actualizado',
    'registry_unreachable'   => 'No se ha podido acceder al registro',
    'showing_cached_catalog' => 'Mostrando el último catálogo en caché.',

    'addon_deleted'              => 'Complemento eliminado',
    'addon_disabled_not_removed' => 'Complemento desactivado, no eliminado',
    'addon_ships_with_phpvms'    => 'Este complemento viene con phpVMS, así que sus archivos no se pueden eliminar desde aquí. Se ha desactivado y sigue en la lista, y sus datos no se han tocado. Desaparecerá cuando despliegues una versión de phpVMS que ya no lo incluya.',

    // Install links (?install=author/package)
    'link_invalid'                  => 'Ese enlace de instalación no es válido',
    'link_invalid_body'             => 'Un complemento se nombra como autor/paquete.',
    'link_no_permission'            => 'No puedes instalar complementos',
    'link_no_permission_body'       => 'Pídeselo a un administrador con permiso para editar complementos.',
    'link_not_found'                => 'Complemento no encontrado',
    'link_not_found_body'           => 'El catálogo del registro no incluye :id.',
    'link_version_unavailable'      => 'Solo se puede instalar la versión actual',
    'link_version_unavailable_body' => 'El registro ofrece :name v:version, no la versión del enlace.',

    // Install job: progress steps, notifications and failures
    'requesting_download'    => 'Solicitando una descarga al registro…',
    'installing'             => 'Instalando…',
    'updating'               => 'Actualizando…',
    'running_migrations'     => 'Ejecutando migraciones…',
    'installed_done'         => 'Instalado.',
    'addon_ready'            => ':name está listo.',
    'addon_install_failed'   => 'La instalación del complemento ha fallado',
    'migration_failed'       => 'La migración ha fallado: :error',
    'registry_incomplete'    => 'La respuesta del registro estaba incompleta.',
    'registry_other_addon'   => 'El registro ha respondido sobre otro complemento.',
    'registry_other_version' => 'El registro ha respondido sobre otra versión.',
    'registry_expired'       => 'La respuesta del registro ha caducado.',
    'release_unavailable'    => 'Esta versión ya no está disponible (puede que se haya retirado).',
    'release_not_ready'      => 'Esta versión todavía no está lista para descargar; vuelve a intentarlo en breve.',
    'mint_failed'            => 'El registro no ha podido generar una descarga (HTTP :status).',

    // Compatibility
    'requires_list'   => 'requiere :requirements',
    'requires_php'    => 'php ≥ :required (tienes :current)',
    'requires_phpvms' => 'phpvms ≥ :required (tienes :current)',
];
