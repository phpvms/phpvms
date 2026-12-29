@extends('app')
@section('title', $profile->name)

@section('content')
    @php
        $memberYear = $profile->memberSince ? \Illuminate\Support\Carbon::parse($profile->memberSince)->utc()->format('Y') : '—';
        $initials = collect(preg_split('/\s+/', trim($profile->name)))->filter()->take(2)->map(fn ($part) => mb_strtoupper(mb_substr($part, 0, 1)))->implode('');
    @endphp

    <x-vms::page name="profile" :label="$profile->name.', pilot profile'" :record="$profile">
        <div class="contents" data-profile-live="header">
        <x-vms::page.header :title="$profile->name">
            <div class="flex flex-wrap items-center gap-2">
                <span x-data="{ failed: false }" class="grid size-12 shrink-0 place-items-center overflow-hidden rounded-full text-sm font-semibold">
                    @if ($profile->avatar)
                        <img src="{{ $profile->avatar }}" alt="{{ $profile->name }}" class="size-full object-cover" x-show="! failed" x-on:error="failed = true" />
                        <span x-show="failed" x-cloak>{{ $initials }}</span>
                    @else
                        {{ $initials }}
                    @endif
                </span>
                @if ($profile->airline)
                    <x-ts-badge color="slate" light :text="$profile->airline->icao.' · '.$profile->airline->name" />
                @endif
                @if ($profile->rank)
                    <x-ts-badge color="primary" light :text="$profile->rank->name" />
                @endif
                <x-ts-badge color="slate" light :text="$profile->state->label" />
                <span class="text-xs">{{ __('airside.profile.member_since', ['year' => $memberYear]) }}</span>
            </div>

            @if ($profile->isOwnProfile && $profile->acars)
                <x-slot:links>
                    <x-ts-button href="{{ route('frontend.profile.acars') }}" sm outline>{{ __('airside.profile.acars_config') }}</x-ts-button>
                </x-slot:links>
            @endif
        </x-vms::page.header>
        </div>

        @if ($profile->isOwnProfile && ($profileEdit ?? null))
            {{-- The owner gets tabs; #settings opens Settings, #security (the security redirect) opens Security. --}}
            <div x-data x-on:profile-saved.window="fetch(location.pathname).then(r => r.text()).then(html => { const next = new DOMParser().parseFromString(html, 'text/html'); document.querySelectorAll('[data-profile-live]').forEach(el => el.replaceWith(next.querySelector(`[data-profile-live='${el.dataset.profileLive}']`) ?? el)) })" x-init="const tab = { '#settings': 'settings', '#security': 'security' }[location.hash]; if (tab) $nextTick(() => { Alpine.$data($el.firstElementChild).selected = tab; setTimeout(() => document.querySelector(location.hash)?.scrollIntoView(), 50) })">
                <x-ts-tab selected="profile" scroll-on-mobile shadowless paddingless>
                    <x-ts-tab.items tab="profile" :title="__('common.profile')">
                        <div class="pt-4">@include('profile.public')</div>
                    </x-ts-tab.items>
                    <x-ts-tab.items tab="settings" :title="trans_choice('common.setting', 2)">
                        <div class="pt-6">@include('profile.settings')</div>
                    </x-ts-tab.items>
                    <x-ts-tab.items tab="security" :title="__('security.title')">
                        <div class="pt-6">@include('profile.security-tab')</div>
                    </x-ts-tab.items>

                    @foreach (\App\Features\Hooks\Facades\Hooks::filter(new \App\Hooks\Filters\FilterProfileTabs($profile)) as $tab)
                        <x-ts-tab.items :tab="$tab->id" :title="$tab->label" wire:key="profile-tab-{{ $tab->id }}">
                            <div class="pt-6">
                                <x-render-hook :fills="[$tab->content]" />
                            </div>
                        </x-ts-tab.items>
                    @endforeach
                </x-ts-tab>
            </div>
        @else
            @include('profile.public')
        @endif
    </x-vms::page>
@endsection
