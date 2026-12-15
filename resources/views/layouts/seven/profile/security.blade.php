{{-- The Security section of the profile edit page: two-factor authentication and passkeys. $security is a App\Features\Profile\SecuritySection (ProfileServiceProvider). --}}
@if (isset($security) && $security->isVisible())
  <div class="card my-4" id="security">
    <div class="card-header d-flex justify-content-between align-items-center">
      <h3 class="mb-0">@lang('security.title')</h3>
      @unless ($security->passwordConfirmed)
        <a href="{{ route('frontend.profile.security') }}" class="btn btn-outline-primary btn-sm">@lang('security.manage')</a>
      @endunless
    </div>
    <div class="card-body">
      @if (is_string(session('status')) && trans()->has('security.status.'.session('status')))
        <div class="alert alert-info" role="status">@lang('security.status.'.session('status'))</div>
      @endif

      @unless ($security->passwordConfirmed)
        <p class="text-muted">@lang('security.confirm_to_manage')</p>
      @endunless

      {{-- Two-factor authentication --}}
      @if ($security->twoFactorAvailable || $security->twoFactorEnabled || $security->twoFactorPending)
        <h5>
          @lang('security.two_factor.title')
          <span class="badge {{ $security->twoFactorEnabled ? 'bg-success' : 'bg-secondary' }}">
            @lang($security->twoFactorEnabled ? 'security.two_factor.on' : 'security.two_factor.off')
          </span>
        </h5>
        <p class="text-muted">@lang('security.two_factor.description')</p>

        @if ($security->passwordConfirmed)
          @if ($security->twoFactorEnabled)
            <details class="mb-3">
              <summary>@lang('security.two_factor.recovery_codes')</summary>
              <p class="text-muted small mt-2">@lang('security.two_factor.recovery_codes_help')</p>
              <pre class="bg-body-tertiary p-2 rounded">{{ implode("\n", $security->recoveryCodes) }}</pre>
              <form method="post" action="{{ route('two-factor.regenerate-recovery-codes') }}" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-secondary btn-sm">@lang('security.two_factor.regenerate')</button>
              </form>
            </details>
            <form method="post" action="{{ route('two-factor.disable') }}">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-outline-danger btn-sm">@lang('security.two_factor.disable')</button>
            </form>
          @elseif ($security->twoFactorPending)
            <p>@lang('security.two_factor.setup')</p>
            <div class="mb-2 bg-white p-2 d-inline-block">{!! $security->qrCodeSvg !!}</div>
            <p class="small">@lang('security.two_factor.setup_key'): <code>{{ $security->setupKey }}</code></p>
            <form method="post" action="{{ route('two-factor.confirm') }}" class="row g-2 align-items-end mb-2">
              @csrf
              <div class="col-auto">
                <label for="two-factor-code" class="form-label">@lang('security.two_factor.code')</label>
                <input type="text" name="code" id="two-factor-code" class="form-control" inputmode="numeric" autocomplete="one-time-code" required>
              </div>
              <div class="col-auto">
                <button type="submit" class="btn btn-primary">@lang('security.two_factor.confirm')</button>
              </div>
              @if ($errors->confirmTwoFactorAuthentication->has('code'))
                <div class="col-12 text-danger">{{ $errors->confirmTwoFactorAuthentication->first('code') }}</div>
              @endif
            </form>
            <form method="post" action="{{ route('two-factor.disable') }}">
              @csrf
              @method('DELETE')
              <button type="submit" class="btn btn-link btn-sm px-0">@lang('security.two_factor.cancel')</button>
            </form>
          @elseif ($security->twoFactorAvailable)
            <form method="post" action="{{ route('two-factor.enable') }}">
              @csrf
              <button type="submit" class="btn btn-primary btn-sm">@lang('security.two_factor.enable')</button>
            </form>
          @endif
        @endif
      @endif

      {{-- Passkeys --}}
      @if ($security->passkeysAvailable || $security->passkeys->isNotEmpty())
        <h5 class="mt-4">@lang('security.passkeys.title')</h5>
        <p class="text-muted">@lang('security.passkeys.description')</p>

        <ul class="list-group mb-3">
          @forelse ($security->passkeys as $passkey)
            <li class="list-group-item d-flex justify-content-between align-items-center">
              <div>
                <strong>{{ $passkey->name }}</strong>
                <div class="text-muted small">
                  @lang('security.passkeys.added_on', ['date' => $passkey->created_at?->toFormattedDateString()])
                  @if ($passkey->last_used_at)
                    &middot; @lang('security.passkeys.last_used', ['date' => $passkey->last_used_at->diffForHumans()])
                  @endif
                </div>
              </div>
              @if ($security->passwordConfirmed)
                <form method="post" action="{{ route('passkey.destroy', $passkey) }}">
                  @csrf
                  @method('DELETE')
                  <button type="submit" class="btn btn-outline-danger btn-sm">@lang('security.passkeys.remove')</button>
                </form>
              @endif
            </li>
          @empty
            <li class="list-group-item text-muted">@lang('security.passkeys.none')</li>
          @endforelse
        </ul>

        @if ($security->passwordConfirmed && $security->passkeysAvailable)
          <div data-passkeys>
            <form class="row g-2 align-items-end" data-passkey-register data-passkey-supported hidden
                  data-options-url="{{ route('passkey.registration-options') }}"
                  data-submit-url="{{ route('passkey.store') }}"
                  data-confirm-url="{{ route('frontend.profile.security') }}"
                  data-success-url="{{ route('frontend.profile.edit', auth()->id()) }}#security"
                  data-error-message="@lang('security.passkeys.failed')">
              <div class="col-auto">
                <label for="passkey-name" class="form-label">@lang('security.passkeys.name')</label>
                <input type="text" name="name" id="passkey-name" class="form-control" placeholder="@lang('security.passkeys.name_placeholder')" maxlength="255" required>
              </div>
              <div class="col-auto">
                <button type="submit" class="btn btn-primary">@lang('security.passkeys.add')</button>
              </div>
            </form>
            <div class="text-danger mt-2" role="alert" data-passkey-error hidden></div>
          </div>
          @vite('resources/js/apps/passkeys/main.js')
        @endif
      @endif
    </div>
  </div>
@endif
