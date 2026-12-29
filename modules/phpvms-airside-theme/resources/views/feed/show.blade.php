{{-- One activity feed entry on its own page (its permalink). Variable: $event (ActivityEventData). --}}
@extends('app')

@section('title', $event->title)

@section('content')
  <x-vms::page name="content-page" :label="__('activity.activity')" hook="feed" :record="$event">
    <x-vms::page.actions hook="feed" :record="$event" class="justify-end" />
    <x-ts-card>
      <x-vms::feed.timeline :events="[$event]" />
    </x-ts-card>
  </x-vms::page>
@endsection
