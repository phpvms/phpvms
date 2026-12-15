@extends('app')
@section('title', $page->name)

@section('content')
  <div class="row">
    <div class="col-12">
      <h1>{{ $page->name }}</h1>

      <x-page-sections :page="$page" :preview="$preview ?? false" />
    </div>
  </div>
@endsection
