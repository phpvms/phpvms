@extends('app')
@section('title', __('oauth.device_title'))

@section('content')
    <div class="row justify-content-center mt-5">
        <div class="col-md-6">
            <div class="card">
                @if (in_array(session('status'), ['authorization-approved', 'authorization-denied'], true))
                    <div class="card-header">
                        <strong>{{ session('status') === 'authorization-approved' ? __('oauth.device_approved_title') : __('oauth.device_denied_title') }}</strong>
                    </div>
                    <div class="card-body" role="status">
                        <p class="mb-0">@lang('oauth.device_return')</p>
                    </div>
                @else
                    <div class="card-header">
                        <strong>@lang('oauth.device_title')</strong>
                    </div>
                    <div class="card-body">
                        <p>@lang('oauth.device_intro')</p>

                        <form method="get" action="{{ route('passport.device.authorizations.authorize') }}">
                            <label for="user_code" class="form-label">@lang('common.code')</label>
                            <input type="text" name="user_code" id="user_code" value="{{ old('user_code') }}"
                                class="form-control @error('user_code') is-invalid @enderror"
                                autocomplete="off" autocapitalize="characters" spellcheck="false" required autofocus>

                            {{-- Passport's own message is English only. --}}
                            @error('user_code')
                                <div class="invalid-feedback d-block" role="alert">@lang('oauth.device_code_invalid')</div>
                            @enderror

                            <button type="submit" class="btn btn-primary mt-3">@lang('common.continue')</button>
                        </form>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
