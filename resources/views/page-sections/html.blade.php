{{--
  Raw HTML: rendered exactly as stored. Stored markup is never compiled by
  Blade, and the theme's vms-* classes (not Tailwind utilities) style it,
  because the database is not scanned when the CSS is built.
--}}
@props(['html' => ''])

@if (filled($html))
  <div data-page-section="core.html">
    {!! $html !!}
  </div>
@endif
