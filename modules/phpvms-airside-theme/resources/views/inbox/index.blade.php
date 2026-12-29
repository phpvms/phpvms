{{-- The pilot's inbox. --}}
@extends('app')

@section('title', __('inbox.inbox'))

@section('content')
  <x-vms::page name="content-page" :label="__('inbox.inbox')" hook="inbox">
    <livewire:inbox::inbox-page />
  </x-vms::page>
@endsection
