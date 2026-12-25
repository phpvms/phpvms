{{-- The add button's popup, handed to TallStackUI's reaction factory as HTML. Variable: $options (face by key). `show` and `$refs` are the factory's. --}}
<div class="vms-reaction-picker grid grid-cols-5 gap-1" role="group" aria-label="{{ __('reactions.add') }}">
    @foreach ($options as $key => $face)
        <button type="button" data-reaction="{{ $key }}" aria-label="{{ $face['label'] }}" title="{{ $face['label'] }}"
            class="grid size-10 cursor-pointer place-items-center rounded-lg text-white outline-hidden transition-[background-color,scale] duration-150 hover:bg-white/15 focus-visible:ring-2 focus-visible:ring-primary-500 active:scale-[0.96]"
            x-on:click="show = false; $refs.button.focus(); $wire.toggle({{ \Illuminate\Support\Js::from($key) }})">
            @if ($face['image'])
                <img src="{{ $face['image'] }}" alt="{{ $face['alt'] }}" aria-hidden="true" width="24" height="24" loading="lazy" class="h-6 w-auto max-w-8 object-contain" />
            @else
                <x-ts-icon name="phosphor.arrow-fat-up.bold" class="size-6" />
            @endif
        </button>
    @endforeach
</div>
