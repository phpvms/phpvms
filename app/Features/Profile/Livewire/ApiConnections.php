<?php

declare(strict_types=1);

namespace App\Features\Profile\Livewire;

use App\Features\Profile\Actions\CreatePersonalToken;
use App\Features\Profile\Actions\RevokeAuthorizedApp;
use App\Features\Profile\Actions\RevokeToken;
use App\Http\Data\ApiConnectionsData;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Computed;
use Livewire\Attributes\On;
use Livewire\Component;

/**
 * API connections: the authorized apps and active tokens cards, with revoke,
 * and a drawer that creates a personal access token (its plaintext is shown once).
 *
 * The lists reload after every change.
 */
class ApiConnections extends Component
{
    public bool $open = false;

    public string $name = '';

    /** @var list<string> */
    public array $scopes = [];

    /** The new token, shown once. Cleared when the drawer closes or opens. */
    public ?string $plainTextToken = null;

    #[On('api-connections.open')]
    public function show(): void
    {
        $this->plainTextToken = null;
        $this->open = true;
    }

    public function updatedOpen(bool $open): void
    {
        if (!$open) {
            $this->plainTextToken = null;
        }
    }

    #[Computed]
    public function connections(): ApiConnectionsData
    {
        return ApiConnectionsData::fromUser($this->pilot());
    }

    public function createToken(): void
    {
        $this->validate([
            'name'     => ['required', 'string', 'max:255'],
            'scopes'   => ['nullable', 'array'],
            'scopes.*' => ['string'],
        ]);

        $this->plainTextToken = app(CreatePersonalToken::class)->handle($this->pilot(), $this->name, $this->scopes);

        $this->reset('name', 'scopes');
        unset($this->connections);
        $this->dispatch('toast', kind: 'success', text: __('profile.token_created'));
    }

    public function revokeToken(string $tokenId): void
    {
        app(RevokeToken::class)->handle($this->pilot(), $tokenId);

        unset($this->connections);
        $this->dispatch('toast', kind: 'success', text: __('profile.token_revoked'));
    }

    public function revokeApp(string $clientId): void
    {
        app(RevokeAuthorizedApp::class)->handle($this->pilot(), $clientId);

        unset($this->connections);
        $this->dispatch('toast', kind: 'success', text: __('profile.app_revoked'));
    }

    public function render(): View
    {
        return view('livewire.profile.api-connections');
    }

    private function pilot(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
