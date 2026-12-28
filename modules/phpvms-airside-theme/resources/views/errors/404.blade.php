@extends('app')

@section('title', __('errors.404.title'))

@section('content')
    <x-vms::errors.panel code="404" :title="__('errors.404.title')" :message="__('errors.404.not_exist')">
        <x-ts-button :href="route('frontend.home')" wire:navigate>{{ __('airside.errors.go_home') }}</x-ts-button>
        <x-ts-button :href="url()->previous()" outline>{{ __('airside.errors.go_back') }}</x-ts-button>
    </x-vms::errors.panel>
@endsection
