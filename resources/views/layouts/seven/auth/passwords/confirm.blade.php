@extends('auth.login_layout')
@section('title', __('security.confirm_password.title'))

@php($canUsePasskey = setting('authentication.passkeys_enabled', false) && auth()->user()?->hasPasskeysEnabled())

@section('content')
  <div class="d-flex flex-column justify-content-center align-items-center">
    <div class="logo-container">
      <img src="{{ public_asset('/assets/img/logo_white.svg') }}" width="320" height="320">
    </div>
    <div class="card w-100" style="max-width: 400px;">
      <div class="card-body">
        <h5 class="card-title">@lang('security.confirm_password.title')</h5>
        <p class="text-muted">@lang('security.confirm_password.description')</p>

        <form method="post" action="{{ route('password.confirm.store') }}" class="form">
          @csrf
          <div class="mb-3">
            <label for="password" class="form-label">@lang('auth.password')</label>
            <input type="password" name="password" id="password" class="form-control" autocomplete="current-password" required autofocus>
            @if ($errors->has('password'))
              <div class="text-danger"><strong>{{ $errors->first('password') }}</strong></div>
            @endif
          </div>
          <div class="d-grid">
            <button type="submit" class="btn btn-primary">@lang('security.confirm_password.submit')</button>
          </div>
        </form>

        @if ($canUsePasskey)
          <div class="mt-3" data-passkeys data-passkey-supported hidden>
            <div class="d-grid">
              <button type="button" class="btn btn-outline-secondary" data-passkey-confirm data-options-url="{{ route('passkey.confirm-options') }}" data-submit-url="{{ route('passkey.confirm') }}" data-error-message="@lang('security.passkeys.failed')">
                <i class="bi bi-fingerprint"></i> @lang('security.confirm_password.with_passkey')
              </button>
            </div>
            <div class="text-danger mt-2" role="alert" data-passkey-error hidden></div>
          </div>
        @endif
      </div>
    </div>
  </div>
@endsection

@section('scripts')
  @if ($canUsePasskey)
    @vite('resources/js/apps/passkeys/main.js')
  @endif
@endsection
