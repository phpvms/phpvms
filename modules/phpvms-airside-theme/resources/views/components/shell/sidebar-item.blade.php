@props(['item', 'key', 'activeKeys'])

{{--
  One menu entry. A group (no url) nests its children and starts open when one
  of them is the current page. An in-app link goes through `route`, so the
  sidebar's `navigate` applies; an external or new-window link goes through
  `href`, which the item renders without wire:navigate.
--}}
@php
    // The Bids item carries the pilot's bid count; no badge at zero.
    $bidCount = ($item['url'] ?? null) === route('frontend.flights.bids') && auth()->check()
        ? \App\Models\Bid::query()->where('user_id', auth()->id())->count()
        : null;
    ['icon' => $icon, 'children' => $children, 'isGroup' => $isGroup, 'active' => $active, 'opened' => $opened, 'inApp' => $inApp] = \Modules\PhpvmsAirsideTheme\Support\NavigationRows::entry($item, $key, $activeKeys, request()->getSchemeAndHttpHost());
@endphp

@if ($isGroup)
    <x-ts-side-bar.item :text="$item['label']" :icon="$icon" :opened="$opened">
        @foreach ($children as $index => $child)
            <x-vms::shell.sidebar-item :item="$child" :key="$key.'.'.$index" :active-keys="$activeKeys" />
        @endforeach
    </x-ts-side-bar.item>
@elseif ($item['new_window'] ?? false)
    <x-ts-side-bar.item :text="$item['label']" :href="$item['url']" :icon="$icon" :current="$active" target="_blank" rel="noopener noreferrer" />
@elseif ($inApp && $bidCount !== null)
    {{-- As in shell.inbox: the page sends the new count when a bid changes, and the stock item cannot hide its badge, so there is one item with it and one without --}}
    <div class="contents" x-data="{ count: {{ $bidCount }} }" x-on:bids-updated.window="count = $event.detail.count">
        <div class="contents" x-show="count" @style(['display: none' => ! $bidCount])>
            <x-ts-side-bar.item :text="$item['label']" :route="$item['url']" :icon="$icon" :current="$active" badge-color="primary">
                <x-slot:badge><span x-text="count">{{ $bidCount }}</span></x-slot:badge>
            </x-ts-side-bar.item>
        </div>
        <div class="contents" x-show="! count" @style(['display: none' => $bidCount])>
            <x-ts-side-bar.item :text="$item['label']" :route="$item['url']" :icon="$icon" :current="$active" />
        </div>
    </div>
@elseif ($inApp)
    <x-ts-side-bar.item :text="$item['label']" :route="$item['url']" :icon="$icon" :current="$active" />
@else
    <x-ts-side-bar.item :text="$item['label']" :href="$item['url']" :icon="$icon" :current="$active" />
@endif
