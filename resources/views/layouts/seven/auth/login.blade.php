@extends('auth.login_layout')
@section('title', __('common.login'))

@php($passkeysEnabled = (bool) setting('authentication.passkeys_enabled', false))

@section('content')
  <div class="d-flex flex-column justify-content-center align-items-center">
  <div class="logo-container">
    <img src="{{ public_asset('/assets/img/logo_white.svg') }}" width="320" height="320">
    </div>
    <div class="card w-100" style="max-width: 400px;">
      <div class="card-body">
        @if (session('status'))
          <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif
        {{-- A second POST finds the return address used up. pageshow: Back restores this page as it was left. --}}
        <form method="post" action="{{ url('/login') }}" onsubmit="if (this.sent) return false; this.sent = true; window.addEventListener('pageshow', () => this.sent = false, { once: true })" class="form" @if ($passkeysEnabled) data-passkey-autofill data-remember="#remember" data-options-url="{{ route('passkey.login-options') }}" data-submit-url="{{ route('passkey.login') }}" data-error-message="@lang('security.passkeys.failed')" @endif>
          @csrf
          <div class="mb-3">
            <label for="email" class="form-label">@lang('common.email') @lang('common.or') @lang('common.pilot_id')</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-person"></i></span>
              <input type="text" name="email" id="email" class="form-control" value="{{ old('email') }}" autocomplete="{{ $passkeysEnabled ? 'username webauthn' : 'username' }}" required>
            </div>
            @if ($errors->has('email'))
              <div class="text-danger">
                <strong>{{ $errors->first('email') }}</strong>
              </div>
            @endif
          </div>

          <div class="mb-3">
            <label for="password" class="form-label">@lang('auth.password')</label>
            <div class="input-group">
              <span class="input-group-text"><i class="bi bi-lock"></i></span>
              <input type="password" name="password" id="password" class="form-control" autocomplete="current-password" required>
            </div>
            @if ($errors->has('password'))
              <div class="text-danger">
                <strong>{{ $errors->first('password') }}</strong>
              </div>
            @endif
          </div>

          <div class="form-check mb-3">
            <input type="checkbox" name="remember" id="remember" class="form-check-input" @checked(old('remember'))>
            <label for="remember" class="form-check-label">@lang('auth.remember_me')</label>
          </div>

          <div class="d-grid">
            <button type="submit" class="btn btn-primary">@lang('common.login')</button>
          </div>
        </form>

        @if ($passkeysEnabled)
          <div class="mt-3" data-passkeys data-passkey-supported hidden>
            <div class="d-grid">
              <button type="button" class="btn btn-outline-secondary" data-passkey-login data-remember="#remember" data-options-url="{{ route('passkey.login-options') }}" data-submit-url="{{ route('passkey.login') }}" data-error-message="@lang('security.passkeys.failed')">
                <i class="bi bi-fingerprint"></i> @lang('security.passkeys.sign_in')
              </button>
            </div>
            <div class="text-danger mt-2" role="alert" data-passkey-error hidden></div>
          </div>
        @endif

        @include('auth.oauth-connections', ['surface' => 'login'])
      </div>
      <div class="card-footer d-flex justify-content-between">
        <a href="{{ url('/register') }}" class="link">@lang('auth.create_account')</a>
        <a href="{{ url('/password/reset') }}" class="link">@lang('auth.forgot_password')?</a>
      </div>
    </div>
  </div>
@endsection

@section('scripts')
  @if ($passkeysEnabled)
    @vite('resources/js/apps/passkeys/main.js')
  @endif
@endsection
