@props(['id', 'icon', 'title', 'description' => null, 'as' => 'h2'])

{{-- A section inside an auth card: icon tile, title and one description line above the fields. Props: as (heading tag), id (heading id), icon (name for x-vms::ui.icon), title, description. Slot: the fields. --}}
<section {{ $attributes->class('grid gap-5 px-5 py-6 sm:px-8 sm:py-7') }} aria-labelledby="{{ $id }}">
    <header class="flex items-center gap-3">
        <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-(--vms-brand-soft) text-(--vms-brand) dark:text-primary-300">
            <x-vms::ui.icon :name="$icon" class="size-5" />
        </span>
        <div class="grid">
            <{{ $as }} id="{{ $id }}" class="text-base font-semibold">{{ $title }}</{{ $as }}>
            @if ($description)
                <p class="text-[13px] text-dark-500 dark:text-dark-400">{{ $description }}</p>
            @endif
        </div>
    </header>

    {{ $slot }}
</section>
