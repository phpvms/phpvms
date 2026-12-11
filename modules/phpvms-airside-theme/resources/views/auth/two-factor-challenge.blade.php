@extends('auth.login_layout')
@section('title', __('security.challenge.title'))

@section('content')
    <x-vms::auth.card :title="__('security.challenge.title')" x-data="{ recovery: {{ $errors->has('recovery_code') ? 'true' : 'false' }} }">
        <form method="post" action="{{ route('two-factor.login.store') }}" class="grid gap-4" x-show="! recovery">
            @csrf
            <p class="text-[13px]">{{ __('security.challenge.code_help') }}</p>

            <div class="grid gap-1">
                <x-ts-input :label="__('security.two_factor.code')" name="code" id="code" type="text" inputmode="numeric" autocomplete="one-time-code" invalidate autofocus />

                @error('code')
                    <div role="alert"><x-ts-error property="code" /></div>
                @enderror
            </div>

            <x-ts-button submit block>{{ __('security.challenge.submit') }}</x-ts-button>
        </form>

        <form method="post" action="{{ route('two-factor.login.store') }}" class="grid gap-4" x-show="recovery" x-cloak>
            @csrf
            <p class="text-[13px]">{{ __('security.challenge.recovery_help') }}</p>

            <div class="grid gap-1">
                <x-ts-input :label="__('security.challenge.recovery_code')" name="recovery_code" id="recovery_code" type="text" autocomplete="one-time-code" invalidate />

                @error('recovery_code')
                    <div role="alert"><x-ts-error property="recovery_code" /></div>
                @enderror
            </div>

            <x-ts-button submit block>{{ __('security.challenge.submit') }}</x-ts-button>
        </form>

        <x-slot:footer>
            <x-ts-button flat sm color="slate" class="underline text-inherit!" x-show="! recovery" x-on:click="recovery = true">{{ __('security.challenge.use_recovery_code') }}</x-ts-button>
            <x-ts-button flat sm color="slate" class="underline text-inherit!" x-show="recovery" x-cloak x-on:click="recovery = false">{{ __('security.challenge.use_code') }}</x-ts-button>
            <a href="{{ url('/login') }}" wire:navigate>{{ __('common.login') }}</a>
        </x-slot:footer>
    </x-vms::auth.card>
@endsection
