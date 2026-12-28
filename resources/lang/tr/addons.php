<?php

declare(strict_types=1);

return [
    'errors' => [
        'already_installed'    => 'Eklenti zaten yüklü: :name',
        'not_installed'        => 'Eklenti yüklü değil: :name',
        'older_version'        => ':version sürümü, yüklü olan :installed sürümünden daha eski.',
        'update_active_theme'  => 'Bu güncelleme, etkin ":theme" temasını yeniden adlandırıyor veya kaldırıyor. Önce başka bir tema seçin.',
        'active_theme_disable' => '":theme" teması etkin tema olduğu için devre dışı bırakılamaz. Önce başka bir tema seçin.',
        'active_theme_delete'  => '":theme" teması etkin tema olduğu için silinemez. Önce başka bir tema seçin.',
        'other_addon'          => 'Pakette ":expected" değil, ":actual" eklentisi var.',
        'invalid_name'         => 'Geçersiz eklenti adı: :name',
        'invalid_theme_name'   => 'Geçersiz tema adı: ":name". Harf, rakam, "-" ve "_" kullanın.',
        'theme_exists'         => '":name" adlı bir tema zaten var.',
        'bundled_delete'       => '":name" eklentisi phpVMS ile birlikte geldiği için silinemez.',
        'bundled_disable'      => '":name" eklentisi phpVMS ile birlikte geldiği için devre dışı bırakılamaz.',
        'update_failed'        => 'Güncelleme başarısız: :error',
    ],
];
