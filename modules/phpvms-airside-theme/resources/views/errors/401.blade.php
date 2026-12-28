@extends('app')

@section('title', __('errors.401.title'))

@section('content')
    <x-vms::errors.panel code="401" :title="__('errors.401.title')" :message="__('airside.errors.not_authorized')">
        <x-ts-button :href="route('frontend.home')" wire:navigate>{{ __('airside.errors.go_home') }}</x-ts-button>
        <x-ts-button :href="url()->previous()" outline>{{ __('airside.errors.go_back') }}</x-ts-button>
    </x-vms::errors.panel>
@endsection
