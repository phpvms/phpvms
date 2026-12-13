<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\Controller;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Contracts\Auth\CanResetPassword;
use Illuminate\Foundation\Auth\ResetsPasswords;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Class ResetPasswordController
 */
class ResetPasswordController extends Controller
{
    use ResetsPasswords {
        sendResetFailedResponse as traitSendResetFailedResponse;
    }

    protected $redirectTo = '/login';

    public function showResetForm(Request $request, ?string $token = null): View
    {
        return view(
            'auth.passwords.reset',
            ['token' => $token, 'email' => $request->email]
        );
    }

    /**
     * Sets the new password without signing the user in: they sign in on /login, which
     * checks the account state and asks for the two-factor code (VMS-143). The trait's
     * version logged them straight in, past both.
     *
     * @param CanResetPassword&User $user
     * @param string                $password
     */
    protected function resetPassword($user, $password): void
    {
        $this->setUserPassword($user, $password);

        $user->setRememberToken(Str::random(60));

        $user->save();

        event(new PasswordReset($user));
    }

    /**
     * An unknown email gets the invalid token error, the same as a bad or expired
     * token for a real account, so the form does not reveal which emails have accounts.
     */
    protected function sendResetFailedResponse(Request $request, $response)
    {
        if ($response === Password::INVALID_USER) {
            $response = Password::INVALID_TOKEN;
        }

        return $this->traitSendResetFailedResponse($request, $response);
    }

    /**
     * Create a new controller instance.
     */
    public function __construct()
    {
        $this->middleware('guest');
    }
}
