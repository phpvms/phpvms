<?php

declare(strict_types=1);

return [
    'registration' => 'Tescil',
    'last_landing' => 'Son iniş',
    'hex_code'     => 'Hex kodu',
    'use_subfleet' => 'Filoyu kullan',
    'duplicate'    => 'Çoğalt',
    'duplicated'   => 'Uçak çoğaltıldı',
    'generate'     => [
        'registration' => 'Tescil oluştur',
        'selcal'       => 'SELCAL oluştur',
        'fin'          => 'FIN oluştur',
        'hex_code'     => 'Hex kodu oluştur',
    ],
    'icao'          => 'ICAO',
    'held_by'       => 'Bloke Eden',
    'available'     => 'Müsait',
    'no_expiry'     => 'Süresiz',
    'hold_note'     => ':pilot için · :until tarihine kadar',
    'release_hold'  => 'Blokeyi Kaldır',
    'hold_released' => 'Bloke kaldırıldı',
    // Shown when a unique value belongs to a soft-deleted aircraft
    'taken_by_deleted' => 'Silinmiş ":aircraft" uçağı tarafından zaten kullanılıyor. Onu geri yüklemek veya kalıcı olarak silmek için ":subfleet" filosunu açıp "Silinmiş kayıtlar" filtresini ayarlayın.',
    // Shown when a subfleet moves to an airline that has one of its FINs
    'fins_taken' => "Bu havayolunun şu FIN'lere sahip uçakları zaten var: :fins",
    'hold_label' => [
        'bid'   => 'Rezervasyon: :flight (:pilot)',
        'ofp'   => 'Uçuş planı: :flight (:pilot)',
        'pirep' => 'PIREP: :flight (:pilot)',
        'tour'  => 'Tur: :name (:pilot)',
    ],
    'weights' => [
        'dow'  => 'Kuru Ağırlık (DOW/OEW)',
        'mzfw' => 'Azami Sıfır Yakıt Ağırlığı (MZFW)',
        'mtow' => 'Azami Kalkış Ağırlığı (MTOW)',
        'mlw'  => 'Azami İniş Ağırlığı (MLW)',
    ],
    'status' => [
        'active'      => 'Aktif',
        'maintenance' => 'Bakım / Onarım',
        'stored'      => 'Yedekte',
        'retired'     => 'Emekli',
        'scrapped'    => 'Hurdaya Ayrıldı',
        'written'     => 'Parçalandı',
    ],
    'state' => [
        'parked' => 'Yerde',
        'in_use' => 'Kullanımda',
        'in_air' => 'Havada',
    ],
    'airframe_source' => [
        'internal' => 'Özel',
    ],
    'held_by_holder'      => 'Bu uçak :holder tarafından bloke edilmiş',
    'held_by_another'     => 'Bu uçak başka biri tarafından bloke edilmiş',
    'release_hold_denied' => 'Uçak blokesini yalnızca süper yönetici kaldırabilir.',
];
