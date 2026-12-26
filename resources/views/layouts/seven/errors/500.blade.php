@extends('app')
@section('title', __('errors.503.title'))

@section('content')
  <div class="d-flex align-items-center justify-content-center">
    <div class="text-center">
      <h1 class="display-1 fw-bold">500</h1>
      <h3 class="fs-3">@lang('errors.503.title')</h3>
      <p class="lead">
        {{ __('errors.inform_webmaster') }}
      </p>
      <div class="lead card">
        <div class="card-body">
          <h4 class="text-danger fw-bold mb-3">{{ __('errors.for_administrators') }}</h4>
        <ul class="list-unstyled">
          <li class="mb-2">
            <i class="bi bi-journal-code text-primary"></i> {{ __('errors.check_logs') }}
          </li>
          <li class="mb-2">
            <i class="bi bi-gear text-primary"></i> {!! __('errors.enable_debug', ['setting' => '<code>APP_DEBUG</code>']) !!}<br>
            <i class="fs-6">{!! __('errors.disable_debug', ['setting' => '<code>APP_DEBUG</code>']) !!}</i>
          </li>
        </ul>
        <p>{{ __('errors.once_more_information') }}</p>
        <ul class="list-unstyled">
          <li class="mb-2">
            <i class="bi bi-chat-dots text-primary"></i> {{ __('errors.ask_for_help') }}
          </li>
          <li class="mb-2">
            <i class="bi bi-tools text-primary"></i> {{ __('errors.resolve_yourself') }}
          </li>
        </ul>
        <p class="text-danger fw-bold mt-4">
          <i class="bi bi-exclamation-triangle-fill"></i> {{ __('errors.screenshot_notice') }}
        </p>
        
        <a href="https://docs.phpvms.net/help" class="btn btn-danger">{{ __('errors.docs_link') }}</a>
        <a href="{{ route('frontend.home') }}" class="btn btn-primary">{{ __('errors.go_home') }}</a>
        <a href="{{ url()->previous() }}" class="btn btn-primary">{{ __('errors.go_back') }}</a>
        </div>

      </div>
    </div>
  </div>
@endsection
