@extends('app')
@section('title', __('errors.404.title'))

@section('content')
  <div class="d-flex align-items-center justify-content-center">
    <div class="text-center">
      <h1 class="display-1 fw-bold">404</h1>
      <h3 class="fs-3">@lang('errors.404.title')</h3>
      <p class="lead">
        {{ __('errors.page_missing') }}
      </p>
      <a href="{{ route('frontend.home') }}" class="btn btn-primary">{{ __('errors.go_home') }}</a>
      <a href="{{ url()->previous() }}" class="btn btn-primary">{{ __('errors.go_back') }}</a>
    </div>
  </div>
@endsection
