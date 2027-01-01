{{--
  Latest news on Airside. Same feed and card markup as the core view, but each
  card opens a TallStackUI modal loaded from the item's own route as a fragment,
  and the browser URL follows the open item (restored when it closes). Without
  JavaScript the card link goes to the full page.
--}}
@props(['heading' => null, 'news' => collect(), 'preview' => false, 'sectionId' => null])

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
  @php
      $modalId = 'news-modal'.($sectionId ? '-'.substr(preg_replace('/[^a-z0-9]/', '', strtolower($sectionId)), 0, 8) : '');
  @endphp

  <div
    class="vms-news-section"
    x-data="{
      modalId: @js($modalId),
      previousUrl: null,
      async openNews(event) {
        const link = event.currentTarget;
        const url = new URL(link.href, window.location.origin);
        this.previousUrl = window.location.pathname + window.location.search + window.location.hash;

        try {
          const response = await fetch(url.pathname + '?fragment=1', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' },
          });

          if (! response.ok) {
            window.location.href = url.toString();
            return;
          }

          const content = document.getElementById(this.modalId + '-content');
          if (content) {
            content.innerHTML = await response.text();
          }

          window.history.replaceState({ newsModal: this.modalId }, '', url.pathname);
          this.$dispatch('modal:' + this.modalId + '-open');
        } catch (error) {
          window.location.href = url.toString();
        }
      },
      closed() {
        if (this.previousUrl !== null) {
          window.history.replaceState({}, '', this.previousUrl);
          this.previousUrl = null;
        }

        const content = document.getElementById(this.modalId + '-content');
        if (content) {
          content.innerHTML = '';
        }
      },
    }"
    x-on:news-modal-closed.window="if ($event.detail.id === modalId) closed()"
  >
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
            <a
              href="{{ route('frontend.news.show', $item) }}"
              class="vms-news-link"
              data-news-card-link
              data-news-modal="{{ $modalId }}"
              x-on:click.prevent="openNews($event)"
            >
              <time datetime="{{ $item->published_at?->toDateString() }}">{{ $item->published_at?->isoFormat('LL') }}</time>
              <h4>{{ $item->subject }}</h4>
              <p>{{ \App\Features\Dashboard\Livewire\LatestNews::excerpt($item->body) }}</p>
            </a>
          </article>
        @endforeach
      </div>
    </section>

    <x-ts-modal
      :id="$modalId"
      size="3xl"
      center
      scrollable
      x-on:close="$dispatch('news-modal-closed', { id: '{{ $modalId }}' })"
    >
      <div id="{{ $modalId }}-content" data-news-modal-content></div>
    </x-ts-modal>
  </div>
@endif
