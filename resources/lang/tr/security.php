<?php

declare(strict_types=1);

/*
 * Two-factor authentication and passkeys: the sign-in pages and the profile's Security section.
 */
return [
    'title'             => 'Güvenlik',
    'description'       => 'İki adımlı doğrulama ve geçiş anahtarları',
    'confirm_to_manage' => 'İki adımlı doğrulamayı veya geçiş anahtarlarını değiştirmek için şifrenizi onaylayın.',
    'manage'            => 'Yönet',

    'two_factor' => [
        'title'               => 'İki adımlı doğrulama',
        'description'         => 'Şifrenizle her giriş yaptığınızda bir doğrulayıcı uygulamadan kod istenir.',
        'on'                  => 'Açık',
        'off'                 => 'Kapalı',
        'enable'              => 'Aç',
        'disable'             => 'Kapat',
        'setup'               => 'Bu QR kodunu doğrulayıcı uygulamanızla tarayın veya kurulum anahtarını girin, ardından uygulamanın gösterdiği 6 haneli kodu yazın.',
        'setup_key'           => 'Kurulum anahtarı',
        'code'                => 'Doğrulama kodu',
        'confirm'             => 'Onayla',
        'cancel'              => 'İptal',
        'recovery_codes'      => 'Kurtarma kodları',
        'recovery_codes_help' => 'Bu kodları güvenli bir yerde saklayın. Doğrulayıcı uygulamanızı kaybederseniz her biri bir kez giriş yapmanızı sağlar.',
        'regenerate'          => 'Yeni kurtarma kodları',
        'unavailable'         => 'Bu sitede iki adımlı doğrulama kullanılamıyor.',
    ],

    'passkeys' => [
        'title'            => 'Geçiş anahtarları',
        'description'      => "Şifreniz yerine parmak izi, yüz tanıma veya cihaz PIN'i ile giriş yapın.",
        'sign_in'          => 'Geçiş anahtarıyla giriş yap',
        'name'             => 'Geçiş anahtarı adı',
        'name_placeholder' => 'örn. MacBook, iPhone',
        'add'              => 'Geçiş anahtarı ekle',
        'remove'           => 'Kaldır',
        'none'             => 'Henüz geçiş anahtarı yok.',
        'added_on'         => 'Eklenme: :date',
        'last_used'        => 'son kullanım :date',
        'failed'           => 'Geçiş anahtarı kullanılamadı. Lütfen tekrar deneyin.',
        'unsupported'      => 'Bu tarayıcı geçiş anahtarlarını desteklemiyor.',
    ],

    'challenge' => [
        'title'             => 'İki adımlı doğrulama',
        'code_help'         => 'Doğrulayıcı uygulamanızdaki 6 haneli kodu girin.',
        'recovery_help'     => 'Kurtarma kodlarınızdan birini girin.',
        'recovery_code'     => 'Kurtarma kodu',
        'use_recovery_code' => 'Kurtarma kodu kullan',
        'use_code'          => 'Doğrulama kodu kullan',
        'submit'            => 'Giriş yap',
    ],

    'confirm_password' => [
        'title'        => 'Şifrenizi onaylayın',
        'description'  => 'Burası güvenli bir alandır. Devam etmek için şifrenizi onaylayın.',
        'submit'       => 'Onayla',
        'with_passkey' => 'Geçiş anahtarıyla onayla',
    ],

    // Keyed by the `status` Fortify and Passkeys flash after a form post.
    'status' => [
        'two-factor-authentication-enabled'   => 'İki adımlı doğrulama kurulumunu aşağıdan tamamlayın.',
        'two-factor-authentication-confirmed' => 'İki adımlı doğrulama açık. Kurtarma kodlarınızı kaydedin.',
        'two-factor-authentication-disabled'  => 'İki adımlı doğrulama kapalı.',
        'recovery-codes-generated'            => 'Yeni kurtarma kodları oluşturuldu. Eskileri artık çalışmaz.',
        'passkey-added'                       => 'Geçiş anahtarı eklendi.',
        'passkey-deleted'                     => 'Geçiş anahtarı kaldırıldı.',
    ],
];
