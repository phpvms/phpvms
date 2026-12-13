{{--
  Latest news: read at render time, so a new item shows up on the next request.
  Subjects and excerpts are escaped; an empty feed leaves no wrapper on the page
  and only a hint in preview.
--}}
@props(['heading' => null, 'news' => collect(), 'preview' => false])

@if ($news->isEmpty())
  @if ($preview)
    <div class="vms-page-sections-empty" data-page-section-hint="core.news">
      @if (filled($heading))
        <p class="vms-section-eyebrow">{{ $heading }}</p>
      @endif
      <p>{{ __('filament.page_section_editor.news_empty_preview') }}</p>
    </div>
  @endif
@else
  <section class="vms-landing-news" data-page-section="core.news" aria-labelledby="page-sections-news-title">
    <div class="vms-section-head">
      <div>
        @if (filled($heading))
          <p class="vms-section-eyebrow">{{ $heading }}</p>
        @endif
        <h2 id="page-sections-news-title" class="vms-section-title">{{ __('filament.page_section_editor.news') }}</h2>
      </div>
    </div>
    <div class="vms-news-grid">
      @foreach ($news as $item)
        <article class="vms-news">
          <time datetime="{{ $item->created_at?->toDateString() }}">{{ $item->created_at?->isoFormat('LL') }}</time>
          <h4>{{ $item->subject }}</h4>
          <p>{{ \App\Features\Dashboard\Livewire\LatestNews::excerpt($item->body) }}</p>
        </article>
      @endforeach
    </div>
  </section>
@endif
