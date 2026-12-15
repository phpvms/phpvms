@extends('app')

@section('title', $news->subject)

@section('content')
  <x-vms::page name="content-page" :label="$news->subject">
    @include('news.fragment', ['news' => $news])
  </x-vms::page>
@endsection
