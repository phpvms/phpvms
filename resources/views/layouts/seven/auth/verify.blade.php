@extends('app')

@section('content')
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-8">
        <div class="card">
          <div class="card-header bg-primary text-white">{{ __('auth.verify.title') }}</div>

          <div class="card-body">
            @if (session('resent'))
              <div class="alert alert-success" role="alert">
                {{ __('auth.verify.resent') }}
              </div>
            @endif

            {{ __('auth.verify.check_email') }}
            {{ __('auth.verify.not_received') }},

            <form class="d-inline" method="POST" action="{{ route('verification.resend') }}">
              @csrf
              <button type="submit" class="btn btn-link p-0 m-0 align-baseline">
                {{ __('auth.verify.request_another') }}
              </button>
              .
            </form>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection
