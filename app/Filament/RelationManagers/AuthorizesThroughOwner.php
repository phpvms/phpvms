<?php

declare(strict_types=1);

namespace App\Filament\RelationManagers;

use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\Model;

use function Filament\get_authorization_response;

/**
 * For related rows with no policy of their own: whoever may change the owner may change them.
 */
trait AuthorizesThroughOwner
{
    protected function getCreateAuthorizationResponse(): Response
    {
        return get_authorization_response('update', $this->getOwnerRecord());
    }

    protected function getEditAuthorizationResponse(Model $record): Response
    {
        return get_authorization_response('update', $this->getOwnerRecord());
    }

    protected function getDeleteAuthorizationResponse(Model $record): Response
    {
        return get_authorization_response('update', $this->getOwnerRecord());
    }

    protected function getDeleteAnyAuthorizationResponse(): Response
    {
        return get_authorization_response('update', $this->getOwnerRecord());
    }
}
