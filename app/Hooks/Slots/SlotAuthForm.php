<?php

declare(strict_types=1);

namespace App\Hooks\Slots;

use App\Features\Hooks\RenderHook;

/**
 * Render hook below the login form and below the register form (airside theme
 * only). The visitor is a guest. `$placement` is `login` or `register`.
 */
final class SlotAuthForm extends RenderHook
{
    public const string LOGIN = 'login';

    public const string REGISTER = 'register';

    public function __construct(
        public readonly string $placement,
    ) {
        parent::__construct();
    }

    public static function name(): string
    {
        return 'auth.form';
    }
}
