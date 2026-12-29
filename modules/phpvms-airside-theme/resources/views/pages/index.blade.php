@extends('app')

@section('title', $page->name)

@section('content')
    <x-vms::page name="content-page" label="{{ $page->name }}" hook="custom-page" :record="$page">
        <x-vms::page.header :title="$page->name" />

        <x-page-sections :page="$page" :preview="$preview ?? false" />
    </x-vms::page>
@endsection
