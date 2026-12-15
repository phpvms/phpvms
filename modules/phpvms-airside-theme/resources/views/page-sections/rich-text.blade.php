{{--
  Authored rich text on the landing pages. The outer section carries the same
  content-container class the news section uses (vms-landing-news) plus its own
  rich-text hook (vms-landing-copy), so the container and horizontal padding
  come from the one shared rule in airside.css and hold wherever the section is
  placed, including directly after a hero. The prose typography is .vms-prose.
  Stored HTML is output as data; Blade never compiles it.
--}}
@props(['html' => ''])

@if (filled($html))
  <section class="vms-landing-news vms-landing-copy" data-page-section="core.rich-text">
    <div class="vms-prose">
      {!! $html !!}
    </div>
  </section>
@endif
