<?php

namespace App\Http\Controllers\Auth;

use App\Contracts\Controller;
use Illuminate\Foundation\Auth\SendsPasswordResetEmails;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;

/**
 * Class ForgotPasswordController
 */
class ForgotPasswordController extends Controller
{
    use SendsPasswordResetEmails {
        sendResetLinkFailedResponse as traitSendResetLinkFailedResponse;
    }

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
     * An unknown email gets the same success answer as a known one, so the
     * form does not reveal which emails have accounts.
     */
    protected function sendResetLinkFailedResponse(Request $request, $response)
    {
        if ($response === Password::INVALID_USER) {
            return $this->sendResetLinkResponse($request, Password::RESET_LINK_SENT);
        }

        return $this->traitSendResetLinkFailedResponse($request, $response);
    }
}
