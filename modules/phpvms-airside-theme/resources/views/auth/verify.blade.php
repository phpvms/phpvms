@extends('auth.login_layout')
@section('title', __('auth.verify.title'))

@section('content')
    <x-vms::auth.card :title="__('auth.verify.title')">
        @if (session('resent'))
            <x-ts-alert color="green" light shadowless role="status">{{ __('auth.verify.resent') }}</x-ts-alert>
        @endif

        <p class="text-[13px]">
            {{ __('auth.verify.check_email') }}
            {{ __('auth.verify.not_received') }},
        </p>

        <form method="POST" action="{{ route('verification.resend') }}">
            @csrf
            <x-ts-button submit block>{{ __('auth.verify.request_another') }}</x-ts-button>
        </form>
    </x-vms::auth.card>
@endsection
