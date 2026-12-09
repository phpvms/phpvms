@extends('auth.login_layout')
@section('title', __('security.challenge.title'))

@section('content')
  @php($useRecoveryCode = $errors->has('recovery_code'))
  <div class="d-flex flex-column justify-content-center align-items-center">
    <div class="logo-container">
      <img src="{{ public_asset('/assets/img/logo_white.svg') }}" width="320" height="320">
    </div>
    <div class="card w-100" style="max-width: 400px;">
      <div class="card-body">
        <h5 class="card-title">@lang('security.challenge.title')</h5>

        <form method="post" action="{{ route('two-factor.login.store') }}" class="form" id="two-factor-code" @if ($useRecoveryCode) hidden @endif>
          @csrf
          <p class="text-muted">@lang('security.challenge.code_help')</p>
          <div class="mb-3">
            <label for="code" class="form-label">@lang('security.two_factor.code')</label>
            <input type="text" name="code" id="code" class="form-control" inputmode="numeric" autocomplete="one-time-code" autofocus>
            @if ($errors->has('code'))
              <div class="text-danger"><strong>{{ $errors->first('code') }}</strong></div>
            @endif
          </div>
          <div class="d-grid">
            <button type="submit" class="btn btn-primary">@lang('security.challenge.submit')</button>
          </div>
        </form>

        <form method="post" action="{{ route('two-factor.login.store') }}" class="form" id="two-factor-recovery" @unless ($useRecoveryCode) hidden @endunless>
          @csrf
          <p class="text-muted">@lang('security.challenge.recovery_help')</p>
          <div class="mb-3">
            <label for="recovery_code" class="form-label">@lang('security.challenge.recovery_code')</label>
            <input type="text" name="recovery_code" id="recovery_code" class="form-control" autocomplete="one-time-code">
            @if ($errors->has('recovery_code'))
              <div class="text-danger"><strong>{{ $errors->first('recovery_code') }}</strong></div>
            @endif
          </div>
          <div class="d-grid">
            <button type="submit" class="btn btn-primary">@lang('security.challenge.submit')</button>
          </div>
        </form>
      </div>
      <div class="card-footer">
        <a href="#" class="link" onclick="['two-factor-code', 'two-factor-recovery'].forEach(id => { const form = document.getElementById(id); form.hidden = !form.hidden; }); return false;">
          @lang('security.challenge.use_recovery_code') / @lang('security.challenge.use_code')
        </a>
      </div>
    </div>
  </div>
@endsection
