@extends('app')
@section('title', __('airside.bids.my_bids'))

@section('content')
    <livewire:bids::bid-list />
@endsection
