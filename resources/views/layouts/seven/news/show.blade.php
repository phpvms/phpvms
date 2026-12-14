@extends('app')

@section('title', $news->subject)

@section('content')
  <div class="row">
    <div class="col-12">
      @include('news.fragment', ['news' => $news])
    </div>
  </div>
@endsection
