@extends('app')

@section('title', $tour->name)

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
@endphp

@section('content')
<x-vms::page name="tour" :label="$tour->name" :record="$tour">
    <x-vms::page.header :title="$tour->name">
        @if ($tour->description)
            <p class="max-w-prose text-[13px]">{{ $tour->description }}</p>
        @endif
        @if ($window)
            <p class="font-mono text-xs">{{ $window }}</p>
        @endif

        <x-slot:links>
            @if ($status)
                <x-ts-badge :color="\Modules\PhpvmsAirsideTheme\Support\StateColor::tallstack($status[0])" light :data-state="$status[0]">{{ $status[1] }}</x-ts-badge>
            @endif
            <a href="{{ route('frontend.tours.index') }}" class="text-xs font-semibold hover:underline" wire:navigate><span aria-hidden="true">← </span>{{ __('airside.tours.all_tours') }}</a>
        </x-slot:links>
    </x-vms::page.header>

    @if ($tour->image)
        <img src="{{ $tour->image }}" alt="{{ $tour->name }}" class="max-h-[280px] w-full rounded-md object-cover" />
    @endif

    <x-render-hook :hook="new \App\Hooks\Slots\SlotTour(\App\Hooks\Slots\SlotTour::ROW, $tour)" />

    <x-ts-card :header="__('airside.tours.legs')">
        @if (count($tour->legs))
            <x-vms::tours.leg-timeline :tour="$tour" />
        @else
            <p class="text-sm">{{ __('airside.tours.legs_not_ready') }}</p>
        @endif
    </x-ts-card>

    <p class="text-sm"><a href="{{ route('frontend.flights.bids') }}" class="hover:underline" wire:navigate>{{ __('airside.tours.back_to_bids') }}</a></p>
</x-vms::page>
@endsection
