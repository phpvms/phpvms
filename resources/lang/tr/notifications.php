<?php

declare(strict_types=1);

return [
    'discord' => [
        /*
         * Broadcast announcements address a Discord channel rather than a
         * request, so these resolve against the application locale.
         */
        'fields' => [
            'dep_airport'  => 'Klk. Havalimanı',
            'arr_airport'  => 'Vrş. Havalimanı',
            'equipment'    => 'Ekipman',
            'flight_time'  => 'Uçuş Süresi',
            'distance'     => 'Mesafe',
            'landing_rate' => 'İniş Hızı',
            'legs'         => 'Etaplar',
        ],

        'pirep_filed'        => ':ident uçuş raporu gönderildi',
        'pirep_filed_status' => 'Uçuş :ident :verb',
        'pirep_diverted'     => ':ident uçuşu farklı meydana yönlendirildi',

        'diverted' => [
            'pilot_in_command'   => 'Sorumlu Pilot: :pilot',
            'flight_no'          => 'Uçuş No',
            'orig'               => 'Çıkış',
            'dest'               => 'Varış',
            'equipment'          => 'Ekipman',
            'diverted'           => 'İnilen Meydan',
            'reason'             => 'Neden',
            'not_reported'       => 'Bildirilmedi',
            'reason_crashed'     => ':airport yakınında düştü',
            'reason_operational' => 'Operasyonel',
        ],
        'flight_by'             => ':mention uçuşu',
        'award_received'        => ':award ödülünü aldı',
        'awarded_to'            => 'Ödül sahibi: :mention',
        'rank_changed'          => 'Rütbe değişti: :rank',
        'rank_changed_for'      => ':mention için rütbe değişti',
        'news'                  => 'Haber: :subject',
        'read_more'             => 'Devamını oku',
        'user_registered'       => 'Yeni Kullanıcı Kaydoldu: :ident',
        'tour_completed'        => ':tour turunu tamamladı',
        'tour_completed_by'     => 'Uçan: :mention',
        'monthly_finances'      => ':month finans raporu',
        'monthly_finances_line' => '**:airline** (:currency): gelir :credits, gider :debits, net **:net**',

        /*
         * Verbs completing "Flight <ident> ...", keyed by PirepPhase value.
         */
        'status' => [
            'INI' => 'başlatıldı',
            'SCH' => 'planlandı',
            'BST' => 'yolcu alımında',
            'RDT' => 'motor çalıştırmaya hazır',
            'PBT' => 'geri itmede',
            'OFB' => 'kalkış kapısından ayrıldı',
            'DIR' => 'buz çözümü için hazır',
            'DIC' => 'buz çözümünde',
            'GRT' => 'yerde geri dönüşte',
            'TXI' => 'taksi yapıyor',
            'TOF' => 'kalkış yaptı',
            'ICL' => 'ilk tırmanışta',
            'TKO' => 'yolda',
            'ENR' => 'yolda',
            'DV'  => 'farklı meydana yöneldi',
            'TEN' => 'yaklaşmada',
            'APR' => 'yaklaşmada',
            'FIN' => 'son yaklaşmada',
            'LDG' => 'iniş yapıyor',
            'LAN' => 'indi',
            'ONB' => 'vardı',
            'ARR' => 'vardı',
            'DX'  => 'iptal edildi',
            'PSD' => 'duraklatıldı',
            'EMG' => 'acil alçalmada',
        ],
    ],
    'mail' => [
        'thanks'         => 'Teşekkürler,',
        'pirep_accepted' => [
            'title'   => 'PIREP Kabul Edildi!',
            'body'    => 'PIREP kaydınız kabul edildi',
            'subject' => 'PIREP Kabul Edildi!',
        ],
        'pirep_rejected' => [
            'title'   => 'PIREP Reddedildi!',
            'body'    => 'PIREP kaydınız reddedildi',
            'subject' => 'PIREP Reddedildi!',
        ],
        'invite' => [
            'title'   => ':app topluluğuna katılmaya davet edildiniz!',
            'body'    => 'Bu e-posta adresiyle hesap açmak için aşağıdaki bağlantıyı kullanabilirsiniz.',
            'button'  => 'Şimdi üye ol',
            'subject' => ':app topluluğuna katılmaya davet edildiniz',
        ],
        'management'        => 'Yönetim, :app',
        'new_login_details' => [
            'intro'          => ':app için yeni giriş bilgileriniz aşağıdadır:',
            'do_not_share'   => 'Bu bilgileri kimseyle paylaşmayın!',
            'email'          => 'E-posta Adresi:',
            'password'       => 'Geçici Şifre:',
            'ready'          => 'Hesabınız kullanıma hazır.',
            'reset_password' => 'İlk girişinizde lütfen şifrenizi sıfırlayın.',
            'button'         => 'Giriş Yap ve Şifreyi Sıfırla',
        ],
        'thanks_for_signing_up' => 'Üye olduğunuz için teşekkürler, :name!',
        'user_pending'          => [
            'body'    => 'Hesabınız onaylanır onaylanmaz bilgilendirileceksiniz!',
            'subject' => 'Kaydınız onay bekliyor',
        ],
        'user_registered' => [
            'body'    => 'Hesabınız kullanıma hazır.',
            'button'  => 'Hesabınızı şimdi ziyaret edin!',
            'subject' => ':app uygulamasına hoş geldiniz!',
        ],
        'user_rejected' => [
            'title'   => 'Merhaba :name,',
            'body'    => 'Havayolumuza kaydınız reddedildi. Sorularınız için lütfen bir yöneticiyle iletişime geçin.',
            'subject' => 'Kaydınız reddedildi',
        ],
        'pilot_id_range' => [
            'title'    => 'Pilot ID Aralığı Kullanımı',
            'capacity' => 'Yapılandırılmış pilot ID aralığı (:start-:end) %:percent doluluk oranında.',
            'in_use'   => ':total pilot ID içinden :taken tanesi kullanımda.',
            'subject'  => 'Pilot ID aralığı kullanımı %:percent',
        ],
        'pirep_submitted' => [
            'title'   => 'Yeni PIREP Gönderildi',
            'body'    => ':pilot yeni bir PIREP gönderdi',
            'subject' => 'Yeni PIREP Gönderildi',
        ],
        'admin_user_registered' => [
            'title'   => 'Yeni bir kullanıcı kaydoldu!',
            'name'    => 'Ad: :name!',
            'email'   => 'E-posta: :email',
            'state'   => 'Durum: :state',
            'subject' => 'Yeni bir kullanıcı kaydoldu',
        ],
        'admin_user_leave' => [
            'title'            => 'Bir pilot izinde',
            'pilot'            => 'Pilot: :pilot',
            'last_pirep'       => 'Son PIREP: :date',
            'no_pirep'         => 'Henüz PIREP yok',
            'last_login'       => 'Son giriş: :date',
            'never_signed_in'  => 'Hiç giriş yapmadı',
            'view_pilot'       => 'Pilotu görüntüle',
            'subject'          => 'Bir pilot izinli olarak işaretlendi',
            'returned_title'   => 'Bir pilot izinden döndü',
            'returned_subject' => 'Bir pilot izinden döndü',
        ],
    ],
    'email_failure' => [
        'title'          => 'E-posta teslimi başarısız',
        'body'           => 'E-posta teslimi başarısız: :error',
        'body_recipient' => ':recipient adresine e-posta gönderilemedi: :error',
    ],
    'journal_currency' => [
        'updated'      => 'Yevmiye para birimleri güncellendi',
        'updated_body' => 'Yevmiye defterleri ve işlemler artık :currency cinsinden.',
        'failed'       => 'Yevmiye para birimi güncellemesi başarısız',
    ],
    'addons' => [
        'v7_skipped'      => 'phpvms 7 modülleri atlandı',
        'v7_skipped_body' => 'Bu modüller 8.x sürümü gerektirdiği için yüklenmedi: :modules. Dosyaları ve verileri korunur.',
        'disabled'        => '":name" eklentisi devre dışı bırakıldı',
        'disabled_body'   => ':source başarısız oldu: :error Eklentiyi düzeltip yeniden etkinleştirin.',
    ],
    'pilot_id_range' => [
        'title' => 'Pilot ID aralığı kullanımı %:percent',
        'body'  => ':total pilot ID içinden :taken tanesi kullanımda (aralık :start-:end).',
    ],
];
