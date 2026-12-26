@extends('app')
@section('title', __('errors.401.title'))

@section('content')
  <div class="d-flex align-items-center justify-content-center">
    <div class="text-center">
      <h1 class="display-1 fw-bold">401</h1>
      <h3 class="fs-3">@lang('errors.401.title')</h3>
      <p class="lead">
        {{ __('errors.not_authorized') }}
      </p>
      <a href="{{ route('frontend.home') }}" class="btn btn-primary">{{ __('errors.go_home') }}</a>
      <a href="{{ url()->previous() }}" class="btn btn-primary">{{ __('errors.go_back') }}</a>
    </div>
  </div>
@endsection
