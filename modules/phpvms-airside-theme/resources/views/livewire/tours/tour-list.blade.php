{{-- The tours index. State comes from App\Features\Tour\Livewire\TourList; the tabs filter in the browser. --}}
@php
    $tours = $this->tours;
    $allCount = count($tours);
    $mineCount = count(array_filter($tours, fn ($tour): bool => $tour->status !== null));
@endphp
<div class="grid gap-6" x-data="{ filter: 'all', all: {{ $allCount }}, mine: {{ $mineCount }}, get count() { return this.filter === 'mine' ? this.mine : this.all } }">
    <x-vms::page.header
        hook="tours"
        :title="__('ui.nav_tours')"
        :description="__('airside.tours.description')"
    >
        <x-slot:links>
            <x-ts-badge color="slate" light><span x-text="filter === 'mine' ? @js(trans_choice('airside.tours.tour_count', $mineCount)) : @js(trans_choice('airside.tours.tour_count', $allCount))">{{ trans_choice('airside.tours.tour_count', $allCount) }}</span></x-ts-badge>
        </x-slot:links>
    </x-vms::page.header>

    <x-ts-button.group shadowless class="w-fit gap-1 rounded-md p-1 [&>*]:rounded! [&>*:not(:first-child)]:ml-0!" :aria-label="__('airside.tours.filter')">
        @foreach (['all' => __('airside.tours.all_tours'), 'mine' => __('airside.tours.my_tours')] as $value => $label)
            <x-ts-button
                flat
                color="slate"
                class="px-3! py-1! text-[13px]! font-medium! text-inherit!"
                x-bind:aria-pressed="filter === '{{ $value }}' ? 'true' : 'false'"
                x-on:click="filter = '{{ $value }}'"
            >{{ $label }}</x-ts-button>
        @endforeach
    </x-ts-button.group>

    @if ($allCount > 0)
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($tours as $tour)
                <x-vms::tours.card
                    wire:key="tour-{{ $tour->id }}"
                    :tour="$tour"
                    :error="$cancelErrors[$tour->id] ?? null"
                />
            @endforeach
        </div>
        <x-vms::ui.empty
            x-show="filter === 'mine' && mine === 0"
            x-cloak
            icon="map"
            :title="__('airside.tours.none_mine_title')"
            :description="__('airside.tours.none_mine_description')"
        />
    @else
        <x-vms::ui.empty icon="map" :title="__('airside.tours.none_title')" :description="__('airside.tours.none_description')" />
    @endif
</div>
