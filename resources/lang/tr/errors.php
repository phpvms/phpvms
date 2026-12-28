<?php

declare(strict_types=1);

return [
    401 => [
        'title'   => 'Yetkisiz Erişim',
        'message' => 'Bu sayfaya erişmek ya da işlemi yapmak için yetkiniz yok! <a href=":link">Buraya</a> tıklayarak ana sayfaya dönebilirsiniz.',
    ],
    404 => [
        'title'     => 'Sayfa Bulunamadı',
        'message'   => 'Talep ettiğiniz sayfa bulunamadı. <a href=":link">Buraya</a> tıklayarak ana sayfaya dönebilirsiniz.',
        'not_exist' => 'İstediğiniz sayfa mevcut değil.',
    ],
    500 => [
        'title'   => 'Sunucu Hatası',
        'message' => 'Bizim tarafımızda bir şeyler ters gitti. Pilotsanız, buraya nasıl geldiğinizi web yöneticinize bildirin.',
    ],
    503 => [
        'title'   => 'Sistem Hatası',
        'message' => 'Çalışma sırasında hata oluştu.',
    ],
    'addon_process' => [
        'timeout' => 'Güncelleme :seconds saniye içinde tamamlanmadı.',
        'killed'  => 'Sunucu PHP işlemini durdurdu (sinyal :signal). Sunucunun belleği yetersiz olabilir.',
        'stopped' => 'PHP işlemi :code koduyla sona erdi.',
    ],
    'database_unreachable' => [
        'title'   => 'Geçici olarak kullanılamıyor',
        'message' => 'Bu site şu anda kapalı. Lütfen kısa süre sonra tekrar deneyin.',
    ],
    'not_installed' => [
        'title'   => 'Henüz kurulmadı',
        'message' => 'phpvms henüz kurulmadı. Bu siteyi siz işletiyorsanız, kurulumu tamamlamak için yükleyiciyi açın.',
        'link'    => 'Yükleyiciyi aç',
    ],
    'not_authorized'         => 'Bu biraz utandırıcı, bu işleve erişmek veya onu gerçekleştirmek için yetkiniz yok.',
    'go_home'                => 'Ana Sayfaya Git',
    'go_back'                => 'Geri Dön',
    'page_missing'           => 'Bu biraz utandırıcı, istediğiniz sayfa mevcut değil.',
    'inform_webmaster'       => 'Normal bir kullanıcıysanız, lütfen bu hatayı ve hataya nasıl ulaştığınızın adımlarını web yöneticinize bildirin.',
    'for_administrators'     => 'Yöneticiler İçin:',
    'check_logs'             => 'Hata ayrıntıları için Laravel günlüklerini kontrol edin',
    'enable_debug'           => 'Ortam dosyasında :setting ayarını etkinleştirin ve bu sayfayı yeniden ziyaret edin',
    'disable_debug'          => ':setting ayarını etkinleştirdiyseniz, güvenlik nedeniyle işiniz bittiğinde devre dışı bırakmayı unutmayın.',
    'once_more_information'  => 'Daha fazla bilgi edindiğinizde:',
    'ask_for_help'           => 'Gerekli tüm ayrıntılarla yardım isteyin',
    'resolve_yourself'       => 'Mümkünse sorunu kendiniz çözmeyi deneyin',
    'screenshot_notice'      => 'Bu sayfanın ekran görüntüsünü paylaşmanız yardımcı olmaz. Bunun yerine ayrıntılı bilgi ekleyin.',
    'docs_link'              => 'phpVMS Belgeleri | Yardım Alma',
    'maintenance_page_title' => 'Sunucu Bakımı',
    'maintenance_title'      => 'Birazdan Döneceğiz!',
    'maintenance_message'    => 'Sunucumuz şu anda bakımda, kısa süre içinde yeniden çevrimiçi olacağız. Sabrınız için teşekkür ederiz!',
    'page_forbidden'         => 'Bu sayfaya erişim izniniz yok.',
    'action_unavailable'     => 'Bu işlem şu anda kullanılamıyor.',
];
