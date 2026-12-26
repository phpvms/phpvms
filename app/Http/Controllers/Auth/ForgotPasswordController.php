<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\Controller;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\View\View;

/**
 * Class ForgotPasswordController
 */
class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails;

    /**
     * ForgotPasswordController constructor.
     */
    public function __construct()
    {
        $this->middleware('guest');
    }

    public function showLinkRequestForm(): View
    {
        return view('auth.passwords.email');
    }

    /**
     * Every email gets the same answers, so the form does not reveal which
     * emails have accounts: the throttle is keyed on the submitted email and
     * IP, not only on real accounts, and an unknown email gets the success
     * message.
     */
    public function sendResetLinkEmail(Request $request): RedirectResponse|JsonResponse
    {
        $this->validateEmail($request);

        $key = 'password-reset:'.$this->credentials($request)['email'].'|'.$request->ip();
        $seconds = (int) config('auth.passwords.'.config('auth.defaults.passwords').'.throttle');

        if ($seconds > 0) {
            if (RateLimiter::tooManyAttempts($key, 1)) {
                return $this->sendResetLinkFailedResponse($request, Password::RESET_THROTTLED);
            }

            RateLimiter::hit($key, $seconds);
        }

        $response = $this->broker()->sendResetLink($this->credentials($request));

        // The broker throttles real accounts only, so its throttle would reveal one.
        if (in_array($response, [Password::RESET_LINK_SENT, Password::INVALID_USER, Password::RESET_THROTTLED], true)) {
            return $this->sendResetLinkResponse($request, Password::RESET_LINK_SENT);
        }

        return $this->sendResetLinkFailedResponse($request, $response);
    }

    /**
     * Emails are stored lowercased (User::email()), so a mixed-case address must
     * still find its account: the success message above would hide the miss.
     */
    protected function credentials(Request $request): array
    {
        return ['email' => mb_strtolower(trim((string) $request->input('email')))];
    }
}
