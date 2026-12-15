{{--
  The landing hero, in the Airside home hero's own shell: the same gradient
  field and hero art, the same title and lead styles, and the hero tokens
  (--vms-hero-*) that colour all of it. Buttons are TallStackUI buttons carrying
  the theme's pill classes; the hero's ink styling is in airside.css.
--}}
@props(['eyebrow' => null, 'title' => null, 'text' => null, 'buttons' => []])

@if (filled($eyebrow) || filled($title) || filled($text) || $buttons !== [])
  <section class="vms-landing-hero" data-page-section="airside.hero">
    <x-vms::landing-hero-art />

    <div class="vms-landing-hero-body">
      @if (filled($eyebrow))
        <p class="vms-landing-eyebrow">{{ $eyebrow }}</p>
      @endif

      @if (filled($title))
        {{-- Authored HTML: the stock hero's second line is a <span> here. --}}
        <h1 class="vms-landing-title">{!! $title !!}</h1>
      @endif

      @if (filled($text))
        <p class="vms-landing-lead">{!! $text !!}</p>
      @endif

      @if ($buttons !== [])
        <div class="vms-landing-actions">
          @foreach ($buttons as $button)
            <x-ts-button
              :href="$button['url']"
              lg
              round="full"
              class="vms-pill {{ $button['style'] === 'primary' ? 'vms-pill--dark' : 'vms-pill--light' }} vms-pill--lg"
            >{{ $button['label'] }}</x-ts-button>
          @endforeach
        </div>
      @endif
    </div>
  </section>
@endif
