{{--
  Body fallback, filtering and order live here, once, for every theme. Each
  section's own view owns its markup; a theme can override that view through
  normal theme lookup without changing the definition.
--}}
@props(['page', 'preview' => false])

@if ($usesBody())
  @if (filled($page->body))
    <article class="vms-prose max-w-3xl text-[14px] leading-relaxed" data-page-body>
      {!! $page->body !!}
    </article>
  @endif
@else
  @foreach ($sections as $section)
    @include($section['view'], [...$section['data'], 'preview' => $preview, 'page' => $page, 'sectionId' => $section['id']])
  @endforeach
@endif
