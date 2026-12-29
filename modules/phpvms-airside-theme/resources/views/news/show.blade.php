@extends('app')

@section('title', $news->subject)

@section('content')
  <x-vms::page name="content-page" :label="$news->subject" hook="news" :record="$news">
    @include('news.fragment', ['news' => $news, 'actions' => true])
  </x-vms::page>
@endsection
