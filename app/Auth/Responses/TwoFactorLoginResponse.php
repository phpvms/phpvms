<?php

declare(strict_types=1);

namespace App\Auth\Responses;

use App\Features\OAuth\Helpers\OAuthLoginFinisher;
use App\Models\User;
use Illuminate\Http\Request;
use Laravel\Fortify\Http\Responses\TwoFactorLoginResponse as FortifyTwoFactorLoginResponse;
use Override;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fortify's response after a passed two-factor challenge. It also finishes a social
 * sign-in that went through the challenge, now that the pilot is logged in and the
 * session has its final id (see OAuthController::loginLinkedUser()).
 */
final class TwoFactorLoginResponse extends FortifyTwoFactorLoginResponse
{
    public function __construct(private readonly OAuthLoginFinisher $loginFinisher) {}

    /**
     * @param Request $request
     */
    #[Override]
    public function toResponse($request): Response
    {
        $user = $request->user();

        if ($user instanceof User) {
            $this->loginFinisher->finishDeferred($user, $request->session());
        }

        return parent::toResponse($request);
    }
}
