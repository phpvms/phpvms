<?php

declare(strict_types=1);

return [
    // Tabs and list controls
    'browse_registry' => 'Kayıt defterine göz at',
    'updates'         => 'Güncellemeler',
    'installed_tab'   => 'Yüklü',
    'browse_tab'      => 'Göz at',
    'registry_tab'    => 'Kayıt Defteri',
    'all_categories'  => 'Tüm kategoriler',
    'search_addons'   => ':count eklenti arasında ad veya yayıncıya göre ara…',
    'no_addons_found' => 'Eklenti bulunamadı.',
    'select_an_addon' => 'Ayrıntılarını görmek için bir eklenti seçin.',

    // Card grid, filters and peek
    'search_placeholder'     => 'Ad, yayıncı veya ID ile ara…',
    'category'               => 'Kategori',
    'official_only'          => 'Yalnızca resmi',
    'badge_update'           => 'Güncelle',
    'untested'               => 'Test edilmedi',
    'no_installable_version' => 'Kayıt defterinde kurulabilir sürüm listelenmiyor.',
    'search_addons_short'    => 'Eklenti ara',
    'any'                    => 'Tümü',
    'sort_name'              => 'Ada göre A–Z',
    'details'                => 'Ayrıntılar',
    'repository_link'        => 'Depo',
    'compatibility'          => 'Uyumluluk',
    'compat_ok'              => 'Bu kurulumda gereksinimleri karşılanıyor.',
    'publisher'              => 'Yayıncı',
    'license'                => 'Lisans',
    'source'                 => 'Kaynak',

    // Enable-state tabs within the active tab
    'state_all'      => 'Tümü',
    'state_enabled'  => 'Etkin',
    'state_disabled' => 'Devre Dışı',

    // Page header
    'heading'               => 'Eklentiler',
    'metric_listed'         => 'Listelenen',
    'metric_updates'        => 'Güncelleme mevcut|Güncelleme mevcut',
    'metric_disabled'       => 'Devre Dışı',
    'check_updates'         => 'Güncellemeleri denetle',
    'no_results_title'      => 'Bu filtrelerle eşleşen sonuç yok',
    'no_results_hint'       => 'Kataloğun geri kalanını görmek için aramayı temizleyin veya farklı bir kategori seçin.',
    'nothing_selected'      => 'Bir eklenti seçin',
    'nothing_selected_hint' => 'Neleri gerektirdiğini, neleri değiştirdiğini ve nereden geldiğini görmek için listeden birini seçin.',

    // Detail register
    'official'         => 'Resmi',
    'official_hint'    => 'Resmi eklenti',
    'website'          => 'Web sitesi',
    'changelog'        => 'Değişiklik günlüğü',
    'changelog_inline' => 'panelde açılır',
    'compatible'       => 'Uyumlu',
    'version'          => 'Sürüm',
    'released'         => 'Yayın tarihi',
    // Register labels. The lowercase `installed`/`latest`/`requires` keys
    // above are inline words in sentences; these are column headings.
    'label_installed' => 'Yüklü',
    'label_latest'    => 'En son',
    'label_requires'  => 'Gereksinimler',
    'label_size'      => 'Boyut',
    'enable'          => 'Etkinleştir',
    'disable'         => 'Devre dışı bırak',
    'remove'          => 'Kaldır',
    'verify_note'     => 'İndirmeler, diske bir şey yazılmadan önce yayıncının SHA-256 değeri ve :host imzasıyla doğrulanır.',
    'showing_range'   => 'Gösterilen: :from–:to / :total',
    'previous'        => 'Önceki',
    'next'            => 'Sonraki',

    // Sync status
    'not_synced'     => 'Kayıt defteri henüz eşitlenmedi',
    'synced_when'    => 'Kayıt defteri eşitlendi: :when',
    'showing_cached' => 'önbellek gösteriliyor',
    'refresh'        => 'yenile',

    // Row and detail facts
    'by'               => 'yayıncı:',
    'by_publisher'     => 'yayıncı: :publisher',
    'installs'         => 'Kurulumlar',
    'update_available' => 'güncelleme mevcut',
    'installed'        => 'yüklü',
    'disabled'         => 'devre dışı',
    'bundled'          => 'phpVMS ile birlikte gelir',
    'bundled_short'    => 'Dahili',
    'requires'         => 'gerektirir',
    'latest'           => 'en son',
    'channel'          => 'kanal',
    'releases'         => 'Sürümler',
    'repository'       => 'depo',
    'verified_note'    => 'sha256 doğrulandı · :host imzaladı',

    // Actions, modal, notifications
    'install'                => 'Yükle',
    'update_to'              => 'v:version sürümüne güncelle',
    'install_name'           => ':name eklentisini yükle',
    'upload_zip'             => '.zip yükle',
    'addon_package'          => 'Eklenti paketi',
    'run_migrations'         => 'Kurulumdan sonra veritabanı migrasyonlarını çalıştır',
    'requires_ok'            => 'gereksinim :req ✓',
    'size'                   => 'boyut :size',
    'verified_download'      => 'İndirme, kayıt defteri imzası ve sha256 ile doğrulanır.',
    'addon_installed'        => 'Eklenti yüklendi',
    'install_failed'         => 'Kurulum başarısız',
    'enable_failed'          => 'Etkinleştirme başarısız',
    'disable_failed'         => 'Devre dışı bırakma başarısız',
    'install_queued'         => 'Kurulum kuyruğa eklendi',
    'install_running_bg'     => 'Kurulum arka planda çalışıyor.',
    'queued'                 => 'Kuyrukta…',
    'catalog_refreshed'      => 'Katalog yenilendi',
    'registry_unreachable'   => 'Kayıt defterine ulaşılamadı',
    'showing_cached_catalog' => 'Önbellekteki son katalog gösteriliyor.',

    'addon_deleted'              => 'Eklenti kaldırıldı',
    'addon_disabled_not_removed' => 'Eklenti devre dışı bırakıldı, kaldırılmadı',
    'addon_ships_with_phpvms'    => 'Bu eklenti phpVMS ile birlikte geldiği için dosyaları buradan kaldırılamaz. Kapatıldı ve listede kalmaya devam ediyor; verilerine dokunulmadı. Onu içermeyen bir phpVMS sürümü dağıttığınızda ortadan kalkacak.',

    // Install links (?install=author/package)
    'link_invalid'                  => 'Bu kurulum bağlantısı geçerli değil',
    'link_invalid_body'             => 'Eklenti adı yazar/paket biçiminde olmalıdır.',
    'link_no_permission'            => 'Eklenti yükleyemezsiniz',
    'link_no_permission_body'       => 'Eklentileri düzenleme izni olan bir yöneticiye başvurun.',
    'link_not_found'                => 'Eklenti bulunamadı',
    'link_not_found_body'           => 'Kayıt defteri kataloğunda :id listelenmiyor.',
    'link_version_unavailable'      => 'Yalnızca mevcut sürüm yüklenebilir',
    'link_version_unavailable_body' => 'Kayıt defteri bağlantıdaki sürümü değil, :name v:version sürümünü sunuyor.',

    // Install job: progress steps, notifications and failures
    'requesting_download'    => 'Kayıt defterinden indirme isteniyor…',
    'installing'             => 'Yükleniyor…',
    'updating'               => 'Güncelleniyor…',
    'running_migrations'     => 'Migrasyonlar çalıştırılıyor…',
    'installed_done'         => 'Yüklendi.',
    'addon_ready'            => ':name hazır.',
    'addon_install_failed'   => 'Eklenti kurulumu başarısız',
    'migration_failed'       => 'Migrasyon başarısız: :error',
    'registry_incomplete'    => 'Kayıt defteri yanıtı eksik.',
    'registry_other_addon'   => 'Kayıt defteri farklı bir eklenti için yanıt verdi.',
    'registry_other_version' => 'Kayıt defteri farklı bir sürüm için yanıt verdi.',
    'registry_expired'       => 'Kayıt defteri yanıtının süresi doldu.',
    'release_unavailable'    => 'Bu sürüm artık mevcut değil (geri çekilmiş olabilir).',
    'release_not_ready'      => 'Bu sürüm henüz indirmeye hazır değil — kısa süre sonra tekrar deneyin.',
    'mint_failed'            => 'Kayıt defteri indirme bağlantısı oluşturamadı (HTTP :status).',

    // Compatibility
    'requires_list'   => 'gereksinim: :requirements',
    'requires_php'    => 'php ≥ :required — sizdeki sürüm :current',
    'requires_phpvms' => 'phpvms ≥ :required — sizdeki sürüm :current',
];
