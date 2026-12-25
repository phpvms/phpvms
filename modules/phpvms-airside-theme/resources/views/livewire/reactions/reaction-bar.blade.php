{{--
  The reaction chips under one thing. Variables: $chips (key, count, mine, label, alt, image), $canReact, $picker (the popup's HTML, or null).
  The root stays even when empty: the page's poll finds the bars by `data-reaction-key`.
--}}
<div data-reaction-key="{{ $type }}:{{ $target }}" @class(['vms-reactions', 'hidden' => $chips === [] && ! $canReact])>
    @if ($chips !== [] || $canReact)
        <div class="flex flex-wrap items-center gap-2" role="group" aria-label="{{ __('reactions.reactions') }}">
            @foreach ($chips as $chip)
                @php
                    $class = \Illuminate\Support\Arr::toCssClasses([
                        'vms-reaction relative inline-flex h-8 items-center gap-1.5 rounded-full border px-2.5 text-xs font-semibold tabular-nums',
                        'border-primary-400 bg-primary-50 text-primary-800 dark:border-primary-500 dark:bg-primary-500/20 dark:text-primary-100' => $chip['mine'],
                        'border-gray-200 text-dark-600 dark:border-dark-600 dark:text-dark-200' => ! $chip['mine'],
                        'cursor-pointer outline-hidden transition-[background-color,border-color,color,scale] duration-150 after:absolute after:-inset-1 hover:border-primary-400 focus-visible:ring-2 focus-visible:ring-primary-500 active:scale-[0.96]' => $canReact,
                    ]);
                    $name = __('reactions.chip', ['name' => $chip['label'], 'count' => $chip['count']]);
                @endphp
                @if ($canReact)
                    <button type="button" class="{{ $class }}" wire:key="reaction-{{ $chip['key'] }}" wire:click="toggle(@js($chip['key']))"
                        aria-pressed="{{ $chip['mine'] ? 'true' : 'false' }}" aria-label="{{ $name }}" title="{{ $chip['label'] }}">
                        @include('livewire.reactions.face', ['face' => $chip])
                        <span aria-hidden="true">{{ $chip['count'] }}</span>
                    </button>
                @else
                    <span class="{{ $class }}" wire:key="reaction-{{ $chip['key'] }}" role="img" aria-label="{{ $name }}" title="{{ $chip['label'] }}">
                        @include('livewire.reactions.face', ['face' => $chip])
                        <span aria-hidden="true">{{ $chip['count'] }}</span>
                    </span>
                @endif
            @endforeach

            @if ($canReact)
                <div wire:key="reaction-add">
                    <x-ts-reaction react-method="toggle" position="top-start" :popup="new \Illuminate\Support\HtmlString($picker)" aria-label="{{ __('reactions.add') }}"
                        class="vms-reaction-add relative inline-flex size-8 cursor-pointer items-center justify-center rounded-full border border-dashed border-gray-300 text-dark-500 outline-hidden transition-[background-color,color,scale] duration-150 after:absolute after:-inset-1 hover:bg-gray-100 hover:text-dark-900 focus-visible:ring-2 focus-visible:ring-primary-500 active:scale-[0.96] dark:border-dark-500 dark:text-dark-300 dark:hover:bg-dark-700 dark:hover:text-dark-50">
                        <x-ts-icon name="phosphor.smiley.bold" class="size-4" />
                    </x-ts-reaction>
                </div>
            @endif
        </div>
    @endif
</div>
