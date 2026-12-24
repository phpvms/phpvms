<?php

declare(strict_types=1);

/*
 * Two-factor authentication and passkeys: the sign-in pages and the profile's Security section.
 */
return [
    'title'             => 'Security',
    'description'       => 'Two-factor authentication and passkeys',
    'confirm_to_manage' => 'Confirm your password to change your two-factor authentication or passkeys.',
    'manage'            => 'Manage',

    'two_factor' => [
        'title'               => 'Two-factor authentication',
        'description'         => 'Ask for a code from an authenticator app each time you sign in with your password.',
        'on'                  => 'On',
        'off'                 => 'Off',
        'enable'              => 'Turn on',
        'disable'             => 'Turn off',
        'setup'               => 'Scan this QR code with your authenticator app, or enter the setup key, then type the 6-digit code it shows.',
        'setup_key'           => 'Setup key',
        'code'                => 'Authentication code',
        'confirm'             => 'Confirm',
        'cancel'              => 'Cancel',
        'recovery_codes'      => 'Recovery codes',
        'recovery_codes_help' => 'Keep these codes somewhere safe. Each one signs you in once if you lose your authenticator app.',
        'regenerate'          => 'New recovery codes',
        'unavailable'         => 'Two-factor authentication is not available on this site.',
    ],

    'passkeys' => [
        'title'            => 'Passkeys',
        'description'      => 'Sign in with your fingerprint, face or device PIN instead of your password.',
        'sign_in'          => 'Sign in with a passkey',
        'name'             => 'Passkey name',
        'name_placeholder' => 'e.g. MacBook, iPhone',
        'add'              => 'Add passkey',
        'remove'           => 'Remove',
        'none'             => 'No passkeys yet.',
        'added_on'         => 'Added :date',
        'last_used'        => 'last used :date',
        'failed'           => 'The passkey could not be used. Please try again.',
        'unsupported'      => 'This browser does not support passkeys.',
    ],

    'challenge' => [
        'title'             => 'Two-factor authentication',
        'code_help'         => 'Enter the 6-digit code from your authenticator app.',
        'recovery_help'     => 'Enter one of your recovery codes.',
        'recovery_code'     => 'Recovery code',
        'use_recovery_code' => 'Use a recovery code',
        'use_code'          => 'Use an authentication code',
        'submit'            => 'Sign in',
    ],

    'confirm_password' => [
        'title'        => 'Confirm your password',
        'description'  => 'This is a secure area. Confirm your password to continue.',
        'submit'       => 'Confirm',
        'with_passkey' => 'Confirm with a passkey',
    ],

    // Keyed by the `status` Fortify and Passkeys flash after a form post.
    'status' => [
        'two-factor-authentication-enabled'   => 'Finish setting up two-factor authentication below.',
        'two-factor-authentication-confirmed' => 'Two-factor authentication is on. Save your recovery codes.',
        'two-factor-authentication-disabled'  => 'Two-factor authentication is off.',
        'recovery-codes-generated'            => 'New recovery codes created. The old ones no longer work.',
        'passkey-added'                       => 'Passkey added.',
        'passkey-deleted'                     => 'Passkey removed.',
    ],
];
