@props(['tour', 'error' => null])

{{--
  One tour as an image card (TourCard). Props: tour (TourListItemData), error (cancel failure for this card).
  Lives inside the tours::tour-list component: the cancel confirm calls cancelTour there, and the bid
  button asks the assignment drawer to open on the tour's active leg.
--}}
@php
    $format = fn (string $date): string => \Illuminate\Support\Carbon::parse($date)->format('M j, Y');
    $window = match (true) {
        $tour->startDate && $tour->endDate => $format($tour->startDate).' – '.$format($tour->endDate),
        (bool) $tour->startDate => __('airside.tours.from_date', ['date' => $format($tour->startDate)]),
        (bool) $tour->endDate => __('airside.tours.until_date', ['date' => $format($tour->endDate)]),
        default => null,
    };
    $status = match ($tour->status) {
        'in_progress' => ['info', __('tours.in_progress', ['completed' => $tour->legsCompleted, 'total' => count($tour->legs)])],
        'completed' => ['success', __('tours.completed')],
        'cancelled' => ['gray', __('airside.tours.cancelled')],
        'expired' => ['warning', __('airside.tours.expired')],
        default => null,
    };
    $actionLabel = match ($tour->status) {
        'in_progress' => __('airside.tours.continue'),
        'completed' => __('airside.tours.fly_again'),
        default => __('airside.tours.bid'),
    };
@endphp
<article
    {{ $attributes->class('vms-tour-card grid content-start overflow-hidden rounded-md') }}
    data-tour-id="{{ $tour->id }}"
    data-mine="{{ $tour->status !== null ? 'true' : 'false' }}"
    x-data="{ expanded: false }"
    x-show="filter === 'all' || @js($tour->status !== null)"
    aria-label="{{ $tour->name }}"
>
    <div class="relative aspect-[16/7]">
        @if ($tour->image)
            <img src="{{ $tour->image }}" alt="{{ $tour->name }}" class="size-full object-cover" loading="lazy" />
        @else
            <div class="grid size-full place-items-center"><x-vms::ui.icon name="photo" class="size-8" /></div>
        @endif
        @if ($status)
            <x-ts-badge :color="\Modules\PhpvmsAirsideTheme\Support\StateColor::tallstack($status[0])" light data-state="{{ $status[0] }}" class="absolute right-2.5 top-2.5">{{ $status[1] }}</x-ts-badge>
        @endif
    </div>

    <div class="grid gap-3 px-4 py-3">
        <div class="grid gap-1">
            @if ($window)
                <p class="font-mono text-xs">{{ $window }}</p>
            @endif
            <h2 class="text-base font-semibold">{{ $tour->name }}</h2>
            @if ($tour->description)
                <p class="text-[13px]">{{ $tour->description }}</p>
            @endif
        </div>

        @if (count($tour->legs))
            <x-vms::tours.leg-timeline :tour="$tour" windowed />
            @if (count($tour->legs) > 8)
                <div class="flex justify-center">
                    <x-ts-button type="button" sm color="slate" light x-on:click="expanded = ! expanded" x-bind:aria-expanded="expanded ? 'true' : 'false'">
                        <span x-text="expanded ? @js(__('airside.tours.show_fewer_legs')) : @js(trans_choice('airside.tours.show_all_legs', count($tour->legs)))">{{ trans_choice('airside.tours.show_all_legs', count($tour->legs)) }}</span>
                    </x-ts-button>
                </div>
            @endif
        @endif

        <x-render-hook :hook="new \App\Hooks\Slots\SlotTour(\App\Hooks\Slots\SlotTour::CARD_BODY, $tour)" />
    </div>

    <div class="flex flex-wrap items-center justify-end gap-2 px-4 py-2.5">
        @if ($error)
            <p class="basis-full text-right text-[13px]" role="alert">{{ $error }}</p>
        @endif

        @if ($tour->status === 'in_progress')
            <x-ts-button type="button" sm color="slate" light :data-prompt="__('airside.tours.cancel_prompt')" :data-confirm="__('airside.tours.cancel_confirm')" :data-keep="__('airside.tours.keep_flying')" x-on:click="$tsui.interaction('dialog').wireable($wire.$id).question($escapeHtml($el.dataset.prompt)).confirm($el.dataset.confirm, 'cancelTour', {{ $tour->id }}).cancel($el.dataset.keep).send()">{{ __('airside.tours.cancel_tour') }}</x-ts-button>
        @endif

        @if ($tour->activeLegFlightId)
            <x-ts-button type="button" sm x-on:click="$dispatch('assignment-drawer.open', { flightId: '{{ $tour->activeLegFlightId }}' })">{{ $actionLabel }}</x-ts-button>
        @else
            <span class="text-[13px]">{{ __('airside.tours.legs_not_ready') }}</span>
        @endif

        <x-render-hook :hook="new \App\Hooks\Slots\SlotTour(\App\Hooks\Slots\SlotTour::CARD_ACTIONS, $tour)" />
    </div>
</article>
