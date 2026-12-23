<?php

declare(strict_types=1);

namespace App\Features\Profile\Livewire;

use App\Features\OAuth\Helpers\OAuthConnectionService;
use App\Features\OAuth\Helpers\OAuthIdentityService;
use App\Features\Profile\Actions\ListConnections;
use App\Models\OAuthConnection;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use TallStackUi\Traits\Interactions;

/**
 * The "Connected accounts" card: link (a redirect to the provider) or unlink in place.
 */
class ConnectedAccounts extends Component
{
    use Interactions;

    public function unlink(string $connectionId, OAuthConnectionService $connections, OAuthIdentityService $identities): void
    {
        $connection = $connections->find($connectionId);
        abort_unless($connection instanceof OAuthConnection, 404);

        $session = Session::getId();

        try {
            $identities->unlink($this->pilot(), $connection);
        } catch (ValidationException $validationException) {
            $this->toast()->error($validationException->validator->errors()->first())->send();

            return;
        }

        $this->pilot()->unsetRelation('identities');
        $toast = $this->toast()->success(__('auth.oauth_unlinked', ['provider' => e($connection->display_name)]));

        // Unlinking the provider this session signed in with ends the session
        if (Session::getId() !== $session) {
            $toast->flash()->send();
            $this->redirectRoute('login');

            return;
        }

        $toast->send();
    }

    public function render(ListConnections $list): View
    {
        return view('livewire.profile.connected-accounts', ['connections' => $list->handle($this->pilot())]);
    }

    private function pilot(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
