@extends('app')
@section('title', __('ui.nav_flights'))

@section('content')
    <livewire:flights::flight-manifest />
    <livewire:flights::flight-overview-drawer />
    <livewire:bids::assignment-drawer />
@endsection
