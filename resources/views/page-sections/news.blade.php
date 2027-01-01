{{--
  Latest news: read at render time, so a new item shows up on the next request.
  Subjects and excerpts are escaped; an empty feed leaves no wrapper on the page
  and only a hint in preview.

  Each card links to the item's own page. With JavaScript its click opens a
  simple dialog loaded from that same route as a fragment; without JavaScript
  the link follows to the full page.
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
          >
            <time datetime="{{ $item->published_at?->toDateString() }}">{{ $item->published_at?->isoFormat('LL') }}</time>
            <h4>{{ $item->subject }}</h4>
            <p>{{ \App\Features\Dashboard\Livewire\LatestNews::excerpt($item->body) }}</p>
          </a>
        </article>
      @endforeach
    </div>
  </section>

  <dialog id="{{ $modalId }}" class="vms-news-modal" aria-modal="true" data-news-modal>
    <div data-news-modal-content></div>
    <form method="dialog">
      <button type="submit">{{ __('common.close') }}</button>
    </form>
  </dialog>

  <script>
    (function () {
      var modalId = @js($modalId);
      var dialog = document.getElementById(modalId);

      if (! dialog || dialog.dataset.newsModalReady) {
        return;
      }

      dialog.dataset.newsModalReady = '1';
      var previousUrl = null;

      document.querySelectorAll('[data-news-modal="' + modalId + '"]').forEach(function (link) {
        link.addEventListener('click', async function (event) {
          if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey || event.button !== 0) {
            return;
          }

          event.preventDefault();

          var url = new URL(link.href, window.location.origin);
          previousUrl = window.location.pathname + window.location.search + window.location.hash;

          try {
            var response = await fetch(url.pathname + '?fragment=1', {
              headers: { 'X-Requested-With': 'XMLHttpRequest' },
            });

            if (! response.ok) {
              window.location.href = url.toString();
              return;
            }

            dialog.querySelector('[data-news-modal-content]').innerHTML = await response.text();
            window.history.replaceState({ newsModal: modalId }, '', url.pathname);
            dialog.showModal();
          } catch (error) {
            window.location.href = url.toString();
          }
        });
      });

      dialog.addEventListener('close', function () {
        if (previousUrl !== null) {
          window.history.replaceState({}, '', previousUrl);
          previousUrl = null;
        }

        dialog.querySelector('[data-news-modal-content]').innerHTML = '';
      });
    })();
  </script>
@endif
