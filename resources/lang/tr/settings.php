<?php

declare(strict_types=1);

/*
 * Labels and descriptions of the core settings, by group and setting name.
 * See App\Support\Settings\SettingDefinition::label().
 */
return [
    'general' => [
        'site_name' => [
            'label'       => 'Site Adı',
            'description' => 'Yönetim panelinde ve sitede gösterilen havayolu adı',
        ],
        'theme' => [
            'label'       => 'Mevcut Tema',
            'description' => 'Şu anda etkin olan tema',
        ],
        'start_date' => [
            'label'       => 'Başlangıç Tarihi',
            'description' => 'Sanal havayolunuzun kurulduğu tarih',
        ],
        'admin_email' => [
            'label'       => 'Yönetici E-postası',
            'description' => 'Sistem bildirimlerinin vb. gönderildiği e-posta',
        ],
        'check_prerelease_version' => [
            'label'       => 'Sürüm kontrolünde ön sürümler',
            'description' => 'Yeni sürüm denetlenirken beta ve diğer ön sürümleri dahil et',
        ],
        'telemetry' => [
            'label'       => "phpvms'e telemetri gönder",
            'description' => 'Kurulumdan sonra, her güncellemeden sonra ve ayda yaklaşık iki kez phpvms sürümünü, PHP sürümünü, veritabanı türünü ve sürümünü rastgele bir kimlikle gönderir. Havayolu adı, web adresi ve e-posta gönderilmez.',
        ],
        'google_analytics_id' => [
            'label'       => 'Google Analytics İzleme Kimliği',
            'description' => 'Google Analytics İzleme Kimliğinizi girin',
        ],
        'record_user_ip' => [
            'label'       => 'Kullanıcı IP adresini kaydet',
            'description' => 'Kayıt/giriş sırasında kullanıcının IP adresini kaydet',
        ],
        'invite_only_registrations' => [
            'label'       => 'Yalnızca Davetle Kayıt',
            'description' => 'İşaretlenirse yalnızca daveti olan kullanıcılar üye olabilir',
        ],
        'disable_registrations' => [
            'label'       => 'Kayıtları devre dışı bırak',
            'description' => 'İşaretlenirse kayıtlar kapatılır ve yalnızca yöneticiler pilot ekleyebilir',
        ],
        'auto_language_detection' => [
            'label'       => 'Otomatik dil algılama',
            'description' => 'İşaretlenirse uygulamanın dili tarayıcı tercihlerinden belirlenir',
        ],
    ],
    'authentication' => [
        'two_factor_enabled' => [
            'label'       => 'İki adımlı doğrulama',
            'description' => 'Pilotlar hesaplarını doğrulayıcı uygulama ve kurtarma kodlarıyla korusun. Kapalıyken kimse açamaz, ancak halihazırda kullanan pilotlardan yine de kod istenir',
        ],
        'passkeys_enabled' => [
            'label'       => 'Geçiş anahtarları',
            'description' => 'Pilotlar geçiş anahtarı ekleyip bunlarla giriş yapabilsin. APP_URL alan adında HTTPS gerektirir',
        ],
    ],
    'captcha' => [
        'enabled' => [
            'label'       => 'hCaptcha Etkin',
            'description' => 'hCaptcha etkin mi',
        ],
        'site_key' => [
            'label'       => 'hCaptcha Site Anahtarı',
            'description' => 'hCaptcha Site Anahtarınız',
        ],
        'secret_key' => [
            'label'       => 'hCaptcha Gizli Anahtarı',
            'description' => 'hCaptcha Gizli Anahtarınız',
        ],
    ],
    'units' => [
        'currency' => [
            'label'       => 'Para Birimi',
            'description' => 'Kullanılacak para birimi',
        ],
        'distance' => [
            'label'       => 'Mesafe Birimleri',
            'description' => 'Görüntülemede kullanılan mesafe birimi',
        ],
        'weight' => [
            'label'       => 'Ağırlık Birimleri',
            'description' => 'Görüntülemede kullanılan ağırlık birimi',
        ],
        'speed' => [
            'label'       => 'Hız Birimleri',
            'description' => 'Görüntülemede kullanılan hız birimi',
        ],
        'altitude' => [
            'label'       => 'İrtifa Birimleri',
            'description' => 'Görüntülemede kullanılan irtifa birimi',
        ],
        'fuel' => [
            'label'       => 'Yakıt Birimleri',
            'description' => 'Görüntülemede kullanılan yakıt birimi',
        ],
        'volume' => [
            'label'       => 'Hacim Birimleri',
            'description' => 'Görüntülemede kullanılan hacim birimi',
        ],
        'temperature' => [
            'label'       => 'Sıcaklık Birimleri',
            'description' => 'Sıcaklık birimi',
        ],
    ],
    'livemap' => [
        'live_time' => [
            'label'       => 'Tamamlanan Uçuş Süresi',
            'description' => 'Bir uçuşun devam etmeyi bıraktıktan sonra haritada kalacağı süre (dakika)',
        ],
        'idle_time' => [
            'label'       => 'Hareketsiz Uçuş Süresi',
            'description' => 'Hareket etmeyen bir uçuşun haritada kalacağı süre (dakika). Duraklatılmış ve ön raporu gönderilmiş ama henüz kalkmamış uçuşları kapsar',
        ],
        'center_coords' => [
            'label'       => 'Merkez Koordinatları',
            'description' => 'Haritanın ortalanacağı yer; LAT,LON olarak girin',
        ],
        'default_zoom' => [
            'label'       => 'Varsayılan Yakınlaştırma',
            'description' => 'Haritadaki başlangıç yakınlaştırma düzeyi',
        ],
        'update_interval' => [
            'label'       => 'Yenileme Aralığı',
            'description' => 'Canlı haritanın verilerini ne sıklıkta güncellediği',
        ],
    ],
    'map' => [
        'custom_style_api_key' => [
            'label'       => 'Özel Stil API Anahtarı',
            'description' => "Özel stil URL'sinin karo isteklerine, gerekiyorsa uygulanan API anahtarı",
        ],
    ],
    'airports' => [
        'auto_airport_lookup' => [
            'label'       => 'Otomatik havalimanı sorgusu',
            'description' => 'Havalimanı eklenmemişse, tarife eklerken sorgulamayı dene',
        ],
        'allow_unadded_airports' => [
            'label'       => 'Eklenmemiş havalimanlarına izin ver',
            'description' => 'Eklenmemiş bir havalimanı kullanılırsa sorgulanıp eklenir',
        ],
        'default_ground_handling_cost' => [
            'label'       => 'Varsayılan Yer Hizmetleri Maliyeti',
            'description' => 'Bir havalimanının Yer Hizmetleri Maliyeti girilmemişse varsayılan olarak bu değeri kullan',
        ],
        'default_jet_a_fuel_cost' => [
            'label'       => 'Varsayılan Jet A Yakıt Maliyeti',
            'description' => 'Bir havalimanının Jet A Yakıt Maliyeti girilmemişse varsayılan olarak bu değeri kullan',
        ],
        'default_100ll_fuel_cost' => [
            'label'       => 'Varsayılan 100LL Yakıt Maliyeti',
            'description' => 'Bir havalimanının 100LL Yakıt Maliyeti girilmemişse varsayılan olarak bu değeri kullan',
        ],
        'default_mogas_fuel_cost' => [
            'label'       => 'Varsayılan MOGAS Yakıt Maliyeti',
            'description' => 'Bir havalimanının MOGAS Yakıt Maliyeti girilmemişse varsayılan olarak bu değeri kullan',
        ],
    ],
    'bids' => [
        'disable_flight_on_bid' => [
            'label'       => 'Rezervasyonda uçuşu kapat',
            'description' => 'Bir uçuş rezerve edildiğinde başka kimse rezerve edemez',
        ],
        'allow_multiple_bids' => [
            'label'       => 'Birden fazla rezervasyona izin ver',
            'description' => 'Bir kişinin birden fazla uçuşu rezerve edip edemeyeceği',
        ],
        'expire_time' => [
            'label'       => 'Sona Erme Süresi',
            'description' => 'Rezervasyonların kaç saat sonra sona ereceği',
        ],
    ],
    'tours' => [
        'max_in_progress' => [
            'label'       => 'Devam eden azami tur sayısı',
            'description' => 'Bir pilotun aynı anda devam ettirebileceği tur sayısı. Sınırsız için 0',
        ],
        'aircraft_hold_days' => [
            'label'       => 'Uçak blokesi (gün)',
            'description' => 'Bir turun hiçbir bacak etkinliği olmadan uçağını ne kadar tutacağı. Süresinin hiç dolmaması için 0',
        ],
    ],
    'activity_feed' => [
        'remove_cancelled_pirep_entries' => [
            'label'       => 'İptal edilen uçuşları akıştan kaldır',
            'description' => 'Bir PIREP iptal edildiğinde tüm kayıtlarını etkinlik akışından kaldır',
        ],
        'public_permalinks' => [
            'label'       => 'Etkinlik akışını ziyaretçilere göster',
            'description' => 'Ziyaretçiler pilot profili etkinliklerini görebilir ve kayıt bağlantılarını açabilir. Rezervasyonlar ziyaretçilere asla gösterilmez',
        ],
        'guests_can_read_comments' => [
            'label'       => 'PIREP yorumlarını ziyaretçilere göster',
            'description' => "Ziyaretçiler bir PIREP'teki yorumları okuyabilir. Yalnızca pilotlar yorum yazabilir",
        ],
        'inbox_prune_days' => [
            'label'       => 'Okunan bildirimleri sakla (gün)',
            'description' => 'Bir pilotun okuduğu bildirimler bu kadar gün sonra gelen kutusundan silinir. Okunmamışlar saklanır. 0, okunanları süresiz saklar',
        ],
    ],
    'flights' => [
        'default_load_factor' => [
            'label'       => 'Doluluk Oranı',
            'description' => 'Bir uçuşun yüzde olarak varsayılan doluluk oranı',
        ],
        'load_factor_variance' => [
            'label'       => 'Doluluk Oranı Sapması',
            'description' => 'Doluluk oranının uçuştan uçuşa ne kadar değişebileceği',
        ],
        'use_cargo_load_factor' => [
            'label'       => 'Farklı Kargo Doluluk Oranı',
            'description' => 'Etkinleştirildiğinde kargo ücretleri için bu değerler kullanılır',
        ],
        'default_cargo_load_factor' => [
            'label'       => 'Kargo Doluluk Oranı',
            'description' => 'Bir uçuşun yüzde olarak varsayılan kargo doluluk oranı',
        ],
        'cargo_load_factor_variance' => [
            'label'       => 'Kargo Doluluk Oranı Sapması',
            'description' => 'Kargo doluluk oranının uçuştan uçuşa ne kadar değişebileceği',
        ],
    ],
    'operations' => [
        'restrict_aircraft_to_rank' => [
            'label'       => 'Uçakları Rütbelere Göre Kısıtla',
            'description' => 'Uçaklar kullanıcının rütbesiyle sınırlandırılır',
        ],
        'restrict_aircraft_to_typerating' => [
            'label'       => 'Uçakları Tip Yetkisine Göre Kısıtla',
            'description' => 'Uçaklar kullanıcının tip yetkileriyle sınırlandırılır',
        ],
        'only_aircraft_at_dpt_airport' => [
            'label'       => 'Kalkışta Uçakları Kısıtla',
            'description' => 'Yalnızca kalkış havalimanındaki uçaklara izin ver',
        ],
        'only_company_aircraft' => [
            'label'       => 'Yalnızca Şirket Uçaklarına İzin Ver',
            'description' => 'Bir uçuşa filo atanmamışsa yalnızca şirket uçakları kullanılır',
        ],
        'block_aircraft' => [
            'label'       => 'Kullanımdaki uçağı kilitle',
            'description' => 'Etkinleştirildiğinde bir uçak aynı anda yalnızca bir aktif rezervasyon, SimBrief OFP ve uçuş/PIREP üzerinde bulunabilir',
        ],
        'advanced_fuel' => [
            'label'       => 'Gelişmiş Yakıt Hesaplamaları',
            'description' => 'Yakıt giderlerinde kalan yakıt miktarının dikkate alınmasını sağlar',
        ],
        'home_hubs_only' => [
            'label'       => "Ana havalimanı olarak hub'lar",
            'description' => 'Pilotlar ana havalimanı olarak yalnızca hub seçebilir',
        ],
        'only_flights_from_current' => [
            'label'       => 'Yalnızca mevcut konumdan uçuşa izin ver',
            'description' => 'Yalnızca bulundukları konumdan uçuşa izin ver',
        ],
        'only_show_flights_from_current' => [
            'label'       => 'Yalnızca mevcut konumdan uçuşları göster',
            'description' => 'Yalnızca bulundukları konumdan uçuşları göster',
        ],
        'hide_flights_outside_days' => [
            'label'       => 'Günü dışındaki uçuşları gizle',
            'description' => 'Bugün (UTC) yapılmayan uçuşları gizle ve rezervasyona kapat',
        ],
    ],
    'simbrief' => [
        'api_key' => [
            'label'       => 'SimBrief API Anahtarı',
            'description' => 'SimBrief API anahtarınız',
        ],
        'only_bids' => [
            'label'       => 'Yalnızca rezervasyonlar için izin ver',
            'description' => 'Brifing yalnızca rezerve edilen uçuşlar için oluşturulabilsin',
        ],
        'expire_hours' => [
            'label'       => 'SimBrief Sona Erme Süresi',
            'description' => 'Kullanılmayan brifinglerin kaç saat sonra kaldırılacağı',
        ],
        'noncharter_pax_weight' => [
            'label'       => 'Tarifeli Yolcu Ağırlığı',
            'description' => 'Charter dışı uçuşlarda bagaj hariç yolcu ağırlığı (lbs)',
        ],
        'noncharter_baggage_weight' => [
            'label'       => 'Tarifeli Bagaj Ağırlığı',
            'description' => 'Charter dışı uçuşlarda yolcu bagaj ağırlığı (lbs)',
        ],
        'charter_pax_weight' => [
            'label'       => 'Charter Yolcu Ağırlığı',
            'description' => 'Charter uçuşlarda bagaj hariç yolcu ağırlığı (lbs)',
        ],
        'charter_baggage_weight' => [
            'label'       => 'Charter Bagaj Ağırlığı',
            'description' => 'Charter uçuşlarda yolcu bagaj ağırlığı (lbs)',
        ],
        'callsign' => [
            'label'       => 'ATC Çağrı Adını Kullan',
            'description' => 'Pilot tanımlayıcısını SimBrief ATC Çağrı Adı olarak kullan',
        ],
        'name_private' => [
            'label'       => "OFP'lerde Gizlenmiş Ad Kullan",
            'description' => 'SimBrief OFP kaptan adı olarak gizlenmiş kullanıcı adını kullan',
        ],
        'use_standard_weights' => [
            'label'       => 'Yalnızca phpVMS Ağırlıklarını Kullan',
            'description' => 'Etkinleştirildiğinde gövde profili tanımları yerine yalnızca phpVMS Yolcu ve Bagaj ağırlıkları kullanılır',
        ],
        'use_custom_airframes' => [
            'label'       => 'Yalnızca Özel Gövde Profillerini Kullan',
            'description' => 'Etkinleştirildiğinde uçuş planlamada birleşik liste yerine yalnızca phpVMS gövde profilleri listelenir',
        ],
    ],
    'pireps' => [
        'disable_manual' => [
            'label'       => "Manuel PIREP'i Devre Dışı Bırak",
            'description' => 'Pilotların site üzerinden PIREP göndermesini engelle',
        ],
        'duplicate_check_time' => [
            'label'       => 'PIREP yinelenme kontrol süresi',
            'description' => 'Yinelenen PIREP kontrolü için dakika cinsinden süre',
        ],
        'tombstone_time' => [
            'label'       => 'Zaman Aşımı Süresi',
            'description' => "Veri göndermeyi bırakmış devam eden bir PIREP'in iptal edilmeden önce ne kadar tutulacağı (saat). Bir PIREP'in yaşı nedeniyle hiç iptal edilmemesi için 0 yapın",
        ],
        'delete_cancelled_hours' => [
            'label'       => "İptal edilen PIREP'leri sil",
            'description' => "İptal edilen bir PIREP'in silineceği süre (saat). Saklamak için 0 yapın",
        ],
        'delete_rejected_hours' => [
            'label'       => "Reddedilen PIREP'leri sil",
            'description' => "Reddedilen bir PIREP'in silineceği süre (saat). Saklamak için 0 yapın",
        ],
        'handle_diversion' => [
            'label'       => 'PIREP farklı meydana inişini yönet',
            'description' => 'Farklı meydana inişleri otomatik yönet (varlıkları taşı ve yeniden konumlandırma uçuşu oluştur)',
        ],
        'auto_accept_flagged' => [
            'label'       => 'İşaretli PIREP kayıtlarını otomatik kabul et',
            'description' => 'İnceleme için işaretlenen bir PIREP kaydını, pilot veya rütbe izin veriyorsa otomatik kabul eder. Kayıt işaretli kalır',
        ],
    ],
    'pilots' => [
        'id_length' => [
            'label'       => 'Pilot ID Uzunluğu',
            'description' => "Bir pilot ID'sinin uzunluğu",
        ],
        'id_code' => [
            'label'       => 'Pilot ID Kodu',
            'description' => "Pilot ID'leri için sabit ICAO kodu",
        ],
        'id_range_enabled' => [
            'label'       => 'Pilot ID Aralığını Etkinleştir',
            'description' => "Yeni atanan pilot ID'lerini numaralı bir aralıkla sınırla",
        ],
        'id_range_start' => [
            'label'       => 'Aralık Başlangıç Numarası',
            'description' => 'Aralık etkinken atanacak en düşük pilot ID',
        ],
        'id_range_end' => [
            'label'       => 'Aralık Bitiş Numarası',
            'description' => 'Aralık etkinken atanacak en yüksek pilot ID',
        ],
        'id_fill_gaps' => [
            'label'       => 'Pilot ID boşluklarını doldur',
            'description' => "Her seferinde en yükseği artırmak yerine boştaki en düşük pilot ID'sini ata",
        ],
        'id_reuse_deleted' => [
            'label'       => "Pilot ID'lerini yeniden kullan (silinen kullanıcılardan)",
            'description' => "Silinen bir pilotun ID'sinin yeni bir pilota atanmasına izin ver",
        ],
        'auto_accept' => [
            'label'       => 'Yeni Pilotu Otomatik Kabul Et',
            'description' => 'Pilot üye olduğunda otomatik olarak kabul et',
        ],
        'auto_leave_days' => [
            'label'       => 'Pilotu İZİNLİ yapma süresi (gün)',
            'description' => 'N gün etkinlik olmazsa pilotu otomatik olarak İZİNLİ durumuna al',
        ],
        'hide_inactive' => [
            'label'       => 'Pasif Pilotları Gizle',
            'description' => 'Pasif pilotları herkese açık görünümde gösterme',
        ],
        'restrict_to_company' => [
            'label'       => 'Uçuşları şirketle sınırla',
            'description' => 'Uçuşları kullanıcının havayoluyla sınırla',
        ],
        'allow_transfer_hours' => [
            'label'       => 'Transfer saatlerine izin ver',
            'description' => 'Kayıt sayfasında transfer saati belirtmeye ve profil sayfasında göstermeye izin ver',
        ],
        'count_transfer_hours' => [
            'label'       => 'Transfer saatlerini hesaplamalara kat',
            'description' => 'Transfer saatlerini rütbeler ve toplam saat gibi hesaplamalara kat',
        ],
    ],
    'notifications' => [
        'discord_public_route' => [
            'label'       => 'Discord Genel Kanal',
            'description' => "Herkese açık bildirimlerin gönderileceği yer: bir Discord Webhook URL'si veya botunuz üzerinden gönderim için bir kanal ID (kanal ID için DISCORD_BOT_TOKEN ayarlanmalıdır)",
        ],
        'discord_private_route' => [
            'label'       => 'Discord Özel Kanal',
            'description' => "Özel (yetkili) bildirimlerin gönderileceği yer: bir Discord Webhook URL'si veya botunuz üzerinden gönderim için bir kanal ID (kanal ID için DISCORD_BOT_TOKEN ayarlanmalıdır)",
        ],
        'discord_color_success' => [
            'label'       => 'Discord Rengi: Başarılı',
            'description' => 'Gönderilen PIREP, ödül, rütbe değişikliği, tamamlanan tur, aylık finans, haber ve yeni kullanıcı mesajları',
        ],
        'discord_color_warning' => [
            'label'       => 'Discord Rengi: Devam Ediyor',
            'description' => 'Olağan uçuş durumu güncellemelerinin mesajları',
        ],
        'discord_color_error' => [
            'label'       => 'Discord Rengi: Sorun',
            'description' => 'Divert, iptal, duraklatma ve acil durum mesajları',
        ],
        'discord_pirep_status' => [
            'label'       => 'Discord PIREP Mesajları (Genel)',
            'description' => 'PIREP durum mesajları (yalnızca önemli olaylar gönderilir)',
        ],
        'mail_pirep_admin' => [
            'label'       => 'PIREP Gönderildi (Yönetici)',
            'description' => 'PIREP gönderildiğinde yöneticilere gönderilen e-postalar',
        ],
        'mail_pirep_user_ack' => [
            'label'       => 'PIREP Kabul Edildi (Pilot)',
            'description' => 'PIREP kabul edildiğinde pilotlara gönderilen e-postalar',
        ],
        'mail_pirep_user_rej' => [
            'label'       => 'PIREP Reddedildi (Pilot)',
            'description' => 'PIREP reddedildiğinde pilotlara gönderilen e-postalar',
        ],
        'mail_news' => [
            'label'       => 'Haber E-postaları',
            'description' => 'Tüm üyelere gönderilen haber e-postaları',
        ],
        'discord_award_awarded' => [
            'label'       => 'Discord Ödül Mesajı (Genel)',
            'description' => 'Bir kullanıcıya ödül verildiğinde Discord bildirimi gönder',
        ],
        'discord_user_rank_changed' => [
            'label'       => 'Discord Kullanıcı Rütbe Değişimi (Genel)',
            'description' => 'Bir kullanıcının rütbesi değiştiğinde Discord bildirimi gönder',
        ],
        'discord_pirep_diverted' => [
            'label'       => 'Discord PIREP Farklı Meydana İniş (Genel)',
            'description' => 'Bir PIREP farklı meydana indiğinde Discord bildirimi gönder',
        ],
        'discord_pirep_filed' => [
            'label'       => 'Discord PIREP Gönderim Mesajı (Genel)',
            'description' => 'Bir PIREP gönderildiğinde Discord bildirimi gönder',
        ],
        'discord_tour_completed' => [
            'label'       => 'Discord Tur Tamamlandı (Genel)',
            'description' => 'Bir pilot bir turu tamamladığında Discord bildirimi gönder',
        ],
        'discord_news' => [
            'label'       => 'Discord Haberler (Genel)',
            'description' => 'Herkese açık bir haber duyurulduğunda Discord bildirimi gönder',
        ],
        'discord_user_registered' => [
            'label'       => 'Discord Yeni Kullanıcı (Özel)',
            'description' => 'Yeni bir kullanıcı kaydolup e-postasını doğruladığında personel kanalına Discord bildirimi gönder',
        ],
        'discord_monthly_finances' => [
            'label'       => 'Discord Aylık Finans (Özel)',
            'description' => "Her ayın 1'inde, her havayolunun önceki aya ait gelir, gider ve net sonucunu personel kanalına gönder",
        ],
    ],
    'fares' => [
        'auto_price' => [
            'label'       => 'Otomatik ücret fiyatlandırması',
            'description' => 'Yapılandırılmış ücret/filo/uçuş fiyatları yerine PIREP ücret fiyatlarını mesafe, koltuk sınıfı ve havayolu türünden hesapla',
        ],
        'low_cost_multiplier' => [
            'label'       => 'Düşük maliyetli havayolu çarpanı',
            'description' => 'PIREP havayolu düşük maliyetli olarak işaretlendiğinde otomatik ücret fiyatına uygulanan çarpan',
        ],
    ],
    'cron' => [
        'random_id' => [
            'label'       => 'Cron Rastgele ID',
            'description' => '',
        ],
    ],
    'registry' => [
        'va_global_id' => [
            'label'       => 'VA Genel Kimliği',
            'description' => '',
        ],
        'public_key' => [
            'label'       => 'Kayıt Defteri Açık Anahtarı',
            'description' => '',
        ],
    ],
    'branding' => [
        'brand_color' => [
            'label'       => 'Marka Rengi',
            'description' => '',
        ],
    ],
    'errors' => [
        'bid_expiry_negative' => 'Rezervasyon süresi negatif olamaz.',
    ],
];
