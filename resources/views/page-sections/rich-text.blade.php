{{--
  Rich text: stored HTML, output as data. Blade never compiles a stored value,
  so a template expression saved by an author is shown literally.
--}}
@props(['html' => ''])

@if (filled($html))
  <div class="vms-prose max-w-3xl text-[14px] leading-relaxed" data-page-section="core.rich-text">
    {!! $html !!}
  </div>
@endif
