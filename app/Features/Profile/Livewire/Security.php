<?php

declare(strict_types=1);

namespace App\Features\Profile\Livewire;

use App\Features\Profile\SecuritySection;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Actions\ConfirmTwoFactorAuthentication;
use Laravel\Fortify\Actions\DisableTwoFactorAuthentication;
use Laravel\Fortify\Actions\EnableTwoFactorAuthentication;
use Laravel\Fortify\Actions\GenerateNewRecoveryCodes;
use Laravel\Fortify\Fortify;
use Laravel\Passkeys\Actions\DeletePasskey;
use Livewire\Component;
use TallStackUi\Traits\Interactions;

/**
 * The profile's Security card without page loads. It runs the same actions as
 * Fortify's routes and keeps their two gates: a recently confirmed password, and
 * the site's two-factor switch for setting one up.
 */
class Security extends Component
{
    use Interactions;

    public string $code = '';

    public function enableTwoFactor(EnableTwoFactorAuthentication $enable): void
    {
        if (!($security = $this->confirmed()) instanceof SecuritySection) {
            return;
        }

        abort_unless($security->twoFactorAvailable, 404);

        $enable($this->pilot());
        Session::forget('two_factor_confirming_at');

        $this->done(Fortify::TWO_FACTOR_AUTHENTICATION_ENABLED);
    }

    public function confirmTwoFactor(ConfirmTwoFactorAuthentication $confirm): void
    {
        if (!($security = $this->confirmed()) instanceof SecuritySection) {
            return;
        }

        abort_unless($security->twoFactorAvailable, 404);

        try {
            $confirm($this->pilot(), $this->code);
        } catch (ValidationException $validationException) {
            // Fortify names its own error bag, which the input does not read
            throw ValidationException::withMessages($validationException->errors());
        }

        $this->reset('code');
        $this->done(Fortify::TWO_FACTOR_AUTHENTICATION_CONFIRMED);
    }

    public function disableTwoFactor(DisableTwoFactorAuthentication $disable): void
    {
        if (!$this->confirmed() instanceof SecuritySection) {
            return;
        }

        $disable($this->pilot());

        $this->reset('code');
        $this->done(Fortify::TWO_FACTOR_AUTHENTICATION_DISABLED);
    }

    public function regenerateRecoveryCodes(GenerateNewRecoveryCodes $generate): void
    {
        if (!$this->confirmed() instanceof SecuritySection) {
            return;
        }

        $generate($this->pilot());

        $this->done(Fortify::RECOVERY_CODES_GENERATED);
    }

    public function removePasskey(int $id, DeletePasskey $delete): void
    {
        if (!$this->confirmed() instanceof SecuritySection) {
            return;
        }

        $delete($this->pilot(), $this->pilot()->passkeys()->findOrFail($id));

        $this->done('passkey-deleted');
    }

    /** The browser registered a passkey; re-rendering lists it. */
    public function passkeyAdded(): void
    {
        $this->toast()->success(__('security.status.passkey-added'))->send();
    }

    public function render(): View
    {
        // SecuritySectionComposer supplies `$security`
        return view('profile.security');
    }

    /**
     * The card's state, or null after sending the pilot to confirm their password.
     */
    private function confirmed(): ?SecuritySection
    {
        $security = SecuritySection::for($this->pilot(), Session::driver());

        if (!$security->passwordConfirmed) {
            $this->redirect(route('frontend.profile.security'));

            return null;
        }

        return $security;
    }

    private function done(string $status): void
    {
        $this->resetValidation();
        $this->toast()->success(__('security.status.'.$status))->send();
    }

    private function pilot(): User
    {
        $user = Auth::user();

        abort_unless($user instanceof User, 403);

        return $user;
    }
}
