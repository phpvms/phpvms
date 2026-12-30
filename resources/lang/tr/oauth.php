<?php

declare(strict_types=1);

return [
    // Admin OAuth client resource
    'client'                  => 'OAuth İstemcisi',
    'clients'                 => 'OAuth İstemcileri',
    'client_name'             => 'Ad',
    'client_type'             => 'İstemci türü',
    'client_type_hint'        => 'Yetkilendirme Kodu, gizli anahtarı olan üçüncü taraf uygulamalar içindir; PKCE, gizli anahtarı olmayan herkese açık uygulamalar (mobil/SPA) içindir; İstemci Kimlik Bilgileri ise makineden makineye erişim içindir.',
    'type_authorization_code' => 'Yetkilendirme Kodu (gizli istemci)',
    'type_pkce'               => 'Yetkilendirme Kodu + PKCE (herkese açık)',
    'type_client_credentials' => 'İstemci Kimlik Bilgileri (makineden makineye)',
    'redirect_uris'           => "Yönlendirme URI'leri",
    'redirect_uris_hint'      => "Yetkilendirmeden sonra kullanıcıların geri gönderileceği adres. Her URI'yi eklemek için Enter'a basın.",
    'grant_types'             => 'Yetki verme türleri',
    'confidential'            => 'Gizli',
    'public_pkce'             => 'Herkese açık (PKCE)',
    'revoked'                 => 'İptal edildi',
    'revoked_hint'            => 'İptal edilen istemciler artık belirteç almak veya kullanmak için kullanılamaz.',
    'rotate_secret'           => 'Gizli anahtarı yenile',
    'rotate_secret_confirm'   => 'Bu işlem yeni bir gizli anahtar oluşturur ve mevcut olanı hemen geçersiz kılar. Eski anahtarı kullanan uygulamalar güncellenene kadar çalışmaz.',
    'secret_created_title'    => 'İstemci gizli anahtarı — şimdi kopyalayın',
    'secret_rotated_title'    => 'Yeni istemci gizli anahtarı — şimdi kopyalayın',
    'secret_created_body'     => 'İstemci ID: :id — Gizli anahtar: :secret. Bu anahtar özetlenmiş olarak saklanır ve tekrar gösterilmez.',

    // User Connections UI
    'connections'                 => 'Bağlantılar',
    'connections_intro'           => "API'ye sizin adınıza erişebilen uygulamaları ve belirteçleri yönetin.",
    'authorized_apps'             => 'Yetkilendirilmiş uygulamalar',
    'authorize_request'           => ':client hesabınıza erişim izni istiyor.',
    'no_authorized_apps'          => 'Hiçbir uygulamayı yetkilendirmediniz.',
    'revoke'                      => 'İptal et',
    'confirm_revoke_token'        => 'Bu belirteç iptal edilsin mi?',
    'confirm_revoke_connection'   => 'Bu uygulamanın erişimi iptal edilsin mi?',
    'scopes'                      => 'Kapsamlar',
    'personal_access_tokens'      => 'Kişisel erişim belirteçleri',
    'personal_access_tokens_hint' => "API'yi kendi betiklerinizden veya ACARS istemcinizden kullanmak için bir belirteç oluşturun. Yalnızca ihtiyaç duyduğunuz kapsamları seçin.",
    'create_token'                => 'Belirteç oluştur',
    'token_name'                  => 'Belirteç adı',
    'no_tokens'                   => 'Henüz kişisel erişim belirteci oluşturmadınız.',
    'token_created_title'         => 'Yeni kişisel erişim belirteciniz',
    'token_created_body'          => 'Şimdi kopyalayın — tekrar gösterilmeyecek.',
    'created'                     => 'Oluşturuldu',
    'expires'                     => 'Sona erme',
    'select_scopes'               => 'Kapsamları seçin',

    // Device code sign-in
    'device_title'          => 'Bir uygulamada oturum açın',
    'device_intro'          => 'Uygulamanızın gösterdiği kodu girin.',
    'device_code_invalid'   => 'Bu kod yanlış veya süresi dolmuş. Oturum açmayı uygulamanızdan yeniden başlatın.',
    'device_compare'        => 'Bu kodun :client içindeki kodla aynı olduğunu kontrol edin. Yalnızca bu oturum açmayı siz başlattıysanız onaylayın.',
    'device_approved_title' => 'Erişime izin verildi',
    'device_denied_title'   => 'Erişim reddedildi',
    'device_return'         => 'Uygulamanıza dönebilirsiniz.',

    // Legacy api key section
    'legacy_key_deprecated' => 'API anahtarının yerini kapsamlı kişisel erişim belirteçleri alıyor. Yukarıdan kişisel erişim belirteci oluşturmayı tercih edin.',
    'scope'                 => [
        'all'            => "Tüm API'ye tam erişim",
        'airlines_read'  => 'Havayollarını okuma',
        'airports_read'  => 'Havalimanlarını okuma',
        'assets_read'    => 'Özel dosyaları okuma (sesler, boya paketleri vb.)',
        'fleet_read'     => 'Filo ve uçakları okuma',
        'flights_read'   => 'Uçuşları, tarifeleri ve brifingleri okuma',
        'pireps_read'    => 'PIREP kayıtlarınızı ve ayrıntılarını okuma',
        'pireps_write'   => 'PIREP gönderme ve güncelleme, ACARS verisi gönderme',
        'user_read'      => 'Profilinizi, filonuzu ve PIREP kayıtlarınızı okuma',
        'bids_write'     => 'Uçuş rezervasyonu oluşturma ve kaldırma',
        'settings_write' => 'Hesap ayarlarınızı güncelleme',
    ],
];
