@extends('app')
@section('title', __('oauth.authorized_apps'))

@section('content')
    <div class="row justify-content-center mt-5">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <strong>{{ $client->name }}</strong>
                </div>
                <div class="card-body">
                    <p>{{ __('oauth.authorize_request', ['client' => $client->name]) }}</p>

                    {{-- Passport's device code entity carries no user code, so it comes from the URL it was looked up by. --}}
                    <div class="text-center my-4">
                        <p class="mb-1">@lang('common.code')</p>
                        <p class="h2 font-monospace" style="letter-spacing: .2em">{{ Str::upper(str_replace('-', '', $request->query('user_code'))) }}</p>
                        <p>{{ __('oauth.device_compare', ['client' => $client->name]) }}</p>
                    </div>

                    @if (count($scopes) > 0)
                        <p>@lang('oauth.scopes'):</p>
                        <ul>
                            @foreach ($scopes as $scope)
                                <li>{{ \App\Support\ApiScope::tryFrom($scope->id)?->description() ?? $scope->description }}</li>
                            @endforeach
                        </ul>
                    @endif

                    <div class="d-flex gap-2 mt-3">
                        <form method="post" action="{{ route('passport.device.authorizations.approve') }}">
                            @csrf
                            <input type="hidden" name="auth_token" value="{{ $authToken }}">
                            <button type="submit" class="btn btn-success">@lang('common.confirm')</button>
                        </form>

                        <form method="post" action="{{ route('passport.device.authorizations.deny') }}">
                            @csrf
                            @method('DELETE')
                            <input type="hidden" name="auth_token" value="{{ $authToken }}">
                            <button type="submit" class="btn btn-danger">@lang('common.cancel')</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
