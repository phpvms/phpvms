{{--
  Ejected from TallStackUI's reaction component. Changes, all only when a `popup` attribute is passed: that HTML replaces the stock
  icon popup (`popup` is the id of the element that holds it), the `class` attribute replaces the stock button classes, and the
  slot is the button's content. The popup is read as innerHTML, so whoever builds it escapes it. Compare with the vendor view after a TallStackUI upgrade.
--}}
@php
    $customization = $classes();
    $popup = $attributes->get('popup');
    $html = \Illuminate\Support\Js::from($popup ?? $content($id));

    if ($popup !== null) {
        $html = 'document.getElementById('.$html.')?.innerHTML';
    }
@endphp

<div wire:ignore
     @if ($popup !== null)
         x-on:keydown.escape="$refs.button.focus()"
     @endif
     x-data="tallstackui_reaction({!! $entangle !!}, {!! $html !!}, @js($position), @js($configurations['delay']), @js($configurations['balloon']), @js($configurations['hover']))"
     @if ($configurations['hover'])
         x-on:pointerenter="enter($event)"
         x-on:pointerleave="leave($event)"
     @endif>
    <button type="button"
            x-on:click="toggle($event)"
            @if ($popup !== null)
                x-bind:aria-expanded="show"
                aria-haspopup="true"
                aria-label="{{ $attributes->get('aria-label') }}"
                title="{{ $attributes->get('aria-label') }}"
            @endif
            dusk="tallstackui_reaction_button"
            x-ref="button"
            class="{{ $popup === null ? $customization['wrapper.first'] : $attributes->get('class') }}"
            {{ $attributes->only('x-on:react') }}
            id="{{ $id }}">
        @if ($popup !== null)
            {{ $slot }}
        @else
        <div class="{{ $customization['wrapper.second'] }}">
            @if ($slot->isNotEmpty())
                {{ $slot }}
            @else
                @foreach ($icons as $icon => $key)
                    @if ($loop->iteration <= 3)
                        <img class="{{ $customization['image'] }}"
                             src="https://fonts.gstatic.com/s/e/notoemoji/latest/{{ $key }}/512.{{ $extension }}">
                    @endif
                @endforeach
            @endif
        </div>
        @endif
        @if ($quantity !== null && $quantity !== '')
            @if (is_string($quantity))
                <p class="{{ $customization['quantity'] }}" x-text="quantity"></p>
            @else
                {{ $quantity }}
            @endif
        @endif
    </button>
</div>
