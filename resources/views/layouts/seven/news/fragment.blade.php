{{--
  One news item's markup in the Seven theme: the same partial is the full page
  and the fragment the modal loads.
--}}
<article data-news-detail>
  <h1>{{ $news->subject }}</h1>
  <p class="text-body-secondary">
    {{ $news->user?->name_private }}@if ($news->user) · @endif{{ show_datetime($news->published_at) }}
  </p>
  <div class="vms-prose">
    {!! $news->body !!}
  </div>
</article>
