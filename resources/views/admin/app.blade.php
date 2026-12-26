{{-- 7.x add-on pages @extends this. It only puts their sections into the admin panel's layout. --}}
{{-- Also covers a route with no middleware at all, which RequireAdminAccess never sees. --}}
@php(abort_unless(auth()->check() && \App\Features\LegacyAdmin\RequireAdminAccess::allows(request()->path(), auth()->user()), 403))
{{-- Turns off the panel's navigation and SPA links, so it must run before the panel boots. --}}
@php(request()->attributes->set('legacy_admin_page', true))
{{-- Without this, Filament finds no admin policy and shows everything to any staff user. --}}
@php(\Filament\Events\ServingFilament::dispatch())
{{-- Booting alone leaves no current panel, and the user menu then has no items. --}}
@php(\Filament\Facades\Filament::setCurrentPanel(\Filament\Facades\Filament::getDefaultPanel()))
@php(\Filament\Facades\Filament::bootCurrentPanel())

<x-filament-panels::layout>
  @push('styles')
    <meta name="base-url" content="{{ url('') }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <link rel="stylesheet" href="{{ public_asset('/assets/legacy/admin.css') }}">
    <style>@yield('css')</style>
  @endpush

  {{-- Before the content: 7.x pages run inline jQuery inside it. --}}
  <script src="{{ public_asset('/assets/global/js/jquery.js') }}"></script>
  <script src="{{ public_asset('/assets/legacy/admin.js') }}"></script>
  <script>
    var BASE_URL = '{{ url('/') }}';
    var PHPVMS_USER_API_KEY = false;
    @yield('scripts_head')
  </script>

  <div class="phpvms-legacy">
    <div class="phpvms-legacy-header">
      <h1>@yield('title')</h1>
      <ul>@yield('actions')</ul>
    </div>

    @foreach (session()->pull('flash_notification', []) as $message)
      <div class="alert alert-{{ $message['level'] ?? 'danger' }}" role="alert">{!! $message['message'] ?? $message !!}</div>
    @endforeach

    @if ($errors->any())
      <div class="alert alert-danger" role="alert">
        @foreach ($errors->all() as $error)
          <div>{{ $error }}</div>
        @endforeach
      </div>
    @endif

    @yield('content')
  </div>

  @push('scripts')
    @yield('scripts')
  @endpush
</x-filament-panels::layout>
