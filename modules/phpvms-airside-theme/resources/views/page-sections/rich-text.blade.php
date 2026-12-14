{{--
  Authored rich text on the landing pages: the same content container and
  horizontal padding as the news section, with prose typography from
  airside.css (.vms-prose). Stored HTML is output as data; Blade never
  compiles it.
--}}
@props(['html' => ''])

@if (filled($html))
  <section class="vms-landing-copy" data-page-section="core.rich-text">
    <div class="vms-prose">
      {!! $html !!}
    </div>
  </section>
@endif
