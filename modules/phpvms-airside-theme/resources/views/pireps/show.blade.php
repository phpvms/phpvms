@extends('app')

@section('title', $pirep->ident)

@php
    $addonTabs = \App\Features\Hooks\Facades\Hooks::filter(new \App\Hooks\Filters\FilterPirepDetailTabs($record));
@endphp

@section('content')
    <x-vms::page name="pirep-detail" :label="__('airside.pireps.detail')" :record="$record">
        <x-ts-link :href="route('frontend.pireps.index')" :text="__('airside.pireps.back_to_logbook')" icon="phosphor.arrow-left.light" sm navigate class="w-fit" wire:navigate />

        @include('pireps.show-summary', ['pirep' => $pirep])

        <div class="px-1">
            <livewire:reactions::reaction-bar type="pirep" :target="$record->id" />
        </div>

        <x-ts-tab selected="summary" scroll-on-mobile shadowless paddingless class="vms-pirep-tabs">
            <x-ts-tab.items tab="summary" :title="__('airside.pireps.summary')">
                <div class="grid items-start gap-4 pt-4 min-[1100px]:grid-cols-[minmax(0,1fr)_22.5rem]">
                    @include('pireps.show-content', ['pirep' => $pirep, 'record' => $record])
                    @include('pireps.show-details', ['pirep' => $pirep, 'record' => $record])
                </div>

                <x-render-hook :hook="new \App\Hooks\Slots\SlotPirepDetail($record)" />
            </x-ts-tab.items>

            <x-ts-tab.items tab="fields" :title="__('airside.pireps.metadata')">
                @include('pireps.show-fields', ['pirep' => $pirep])
            </x-ts-tab.items>

            @foreach ($addonTabs as $tab)
                <x-ts-tab.items :tab="$tab->id" :title="$tab->label" wire:key="pirep-tab-{{ $tab->id }}">
                    <div class="pt-4">
                        <x-render-hook :fills="[$tab->content]" />
                    </div>
                </x-ts-tab.items>
            @endforeach
        </x-ts-tab>
    </x-vms::page>
@endsection

@section('scripts')
    @airsideVite(['resources/js/islands/route-map.ts'])
@endsection
