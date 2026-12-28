@extends('app')
@section('title', __('credits.page_title'))
@section('content')
  <div class="row row-cols-2">
    <div class="col-sm-5">
      <div class="card">
        <div class="card-header bg-primary text-white">PHPVMS v7</div>
        <div class="card-body p-1">
          <img src="{{ public_asset('/assets/img/logo_blue_bg.svg') }}" width="100%" alt=""/>
          <p class="description">{{ __('credits.tagline_title') }}</p>
        </div>
        <div class="card-footer text-start p-1">
          <a href="https://docs.phpvms.net" target="_blank" class="btn btn-sm btn-primary">{{ __('credits.documents_and_guides_title') }}</a>
          <a href="https://docs.phpvms.net/#license" target="_blank" class="btn btn-sm btn-primary">{{ __('credits.license') }}</a>
        </div>
      </div>
    </div>
    <div class="col-sm-7">
      @foreach($modules as $module)
        <div class="card mb-2">
          <div class="card-header bg-primary text-white">{{ $module->name }}</div>
          <div class="card-body p-1">
            <p class="description">{{ $module->description }}</p>
            @if($module->version)
              <p class="description">{{ __('credits.version_label', ['version' => $module->version]) }}</p>
            @endif
          </div>
          <div class="card-footer text-start p-1">
            @if($module->active)
              <span class="btn btn-success btn-sm disabled" title="{{ __('common.active') }}"><i class="bi bi-check-lg"></i></span>
            @else
              <span class="btn btn-warning btn-sm disabled" title="{{ __('credits.not_active_title') }}"><i class="bi bi-x-lg"></i></span>
            @endif
            <span class="float-end">
              @if($module->attribution)
                <a href="{{ $module->attribution->url }}" target="_blank" class="btn btn-sm btn-outline-danger">{{ $module->attribution->text }}</a>
              @endif
              @if($module->readme_url)
                <a href="{{ $module->readme_url }}" target="_blank" class="btn btn-sm btn-outline-primary">{{ __('credits.readme') }}</a>
              @endif
              @if($module->license_url)
                <a href="{{ $module->license_url }}" target="_blank" class="btn btn-sm btn-outline-primary">{{ __('credits.license') }}</a>
              @endif
            </span>
          </div>
        </div>
      @endforeach
    </div>
  </div>
@endsection
