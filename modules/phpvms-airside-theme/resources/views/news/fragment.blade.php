{{--
  One news item's markup. Used inside the full news page and as the fragment the
  news section's modal loads from /news/{slug}?fragment=1.
--}}
<article class="vms-news-detail grid gap-4" data-news-detail>
  <header class="grid gap-2 px-1.5">
    <h1 class="vms-page-title m-0 text-4xl leading-none font-extrabold tracking-tight sm:text-5xl">{{ $news->subject }}</h1>
    <p class="vms-page-description m-0 max-w-2xl text-sm">
      {{ $news->user?->name_private }}@if ($news->user) · @endif{{ show_datetime($news->created_at) }}
    </p>
  </header>

  <div class="vms-prose max-w-3xl text-[14px] leading-relaxed">
    {!! $news->body !!}
  </div>
</article>
