@props(['title', 'description' => null, 'id' => null, 'save' => null])

{{-- A settings section: the title and description above a card of rows (<x-vms::form.field inline class="px-5">). Props: title, description, id (heading id, for aria-labelledby). Slot: the rows. Named slot `actions`: buttons at the right of the title. save: a ProfileEdit section key; adds a footer Save button that saves only this section. Named slot `footer`: other footer buttons. --}}
<section {{ $attributes->class('grid gap-3') }} @if ($id) aria-labelledby="{{ $id }}" @endif>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <div class="grid gap-0.5">
            <h2 @if ($id) id="{{ $id }}" @endif class="m-0 text-base font-bold tracking-tight text-(--vms-brand) dark:text-primary-300">{{ $title }}</h2>
            @if ($description)
                <p class="m-0 text-[13px] text-dark-500 dark:text-dark-400">{{ $description }}</p>
            @endif
        </div>
        {{ $actions ?? '' }}
    </div>

    <x-ts-card scope="airside.settings">
        {{ $slot }}
        @if ($save)
            <x-slot:footer end>
                <x-ts-button wire:click="save('{{ $save }}')" wire:loading.attr="disabled" wire:target="save" sm>{{ __('comments.save') }}</x-ts-button>
            </x-slot:footer>
        @elseif (isset($footer))
            <x-slot:footer end>{{ $footer }}</x-slot:footer>
        @endif
    </x-ts-card>
</section>
