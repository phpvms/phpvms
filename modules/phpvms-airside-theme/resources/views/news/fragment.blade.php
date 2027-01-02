{{--
  One news item's markup. Used inside the full news page and as the fragment the
  news section's modal loads from /news/{slug}?fragment=1.
--}}
<article class="vms-news-detail grid min-w-0 grid-cols-1 gap-6" data-news-detail>
  <header class="flex flex-wrap items-end justify-between gap-4 border-b border-gray-200 pb-5 dark:border-dark-700">
    <div class="grid min-w-0 gap-4">
      <h1 class="vms-page-title m-0 text-4xl leading-none font-extrabold tracking-tight text-balance wrap-break-word sm:text-5xl">{{ $news->subject }}</h1>
      <div class="vms-news-byline flex items-center gap-3">
        @if ($news->user)
          <x-ts-avatar :image="$news->user->resolveAvatarUrl()" :text="mb_strtoupper(mb_substr($news->user->name, 0, 2))" sm />
        @endif
        <p class="vms-page-description m-0 grid text-sm">
          @if ($news->user)
            <span class="font-semibold">{{ $news->user->name_private }}</span>
          @endif
          <time class="text-xs tabular-nums" datetime="{{ $news->published_at->toIso8601String() }}">{{ show_datetime($news->published_at) }}</time>
        </p>
      </div>
    </div>
    {{-- Not in the news section's modal, which loads this fragment on its own. --}}
    @if ($actions ?? false)
      <x-vms::page.actions hook="news" :record="$news" />
    @endif
  </header>

  <div class="vms-prose">
    {!! $news->body !!}
  </div>
</article>
