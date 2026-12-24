@props(['placement' => 'topbar'])

{{-- The menu's Inbox entry. Plain Blade on purpose: the sidebar prints its slot twice, which one Livewire component cannot survive. --}}
@php
    // The sidebar and top bar both ask more than once; count once per request
    $unread = request()->attributes->get('inbox.unread') ?? \App\Features\Inbox\Inbox::unreadCount(auth()->user());
    request()->attributes->set('inbox.unread', $unread);
    $current = request()->routeIs('frontend.inbox.*');
@endphp

<div class="contents" x-data="{ unread: {{ $unread }} }" x-on:inbox-updated.window="unread = $event.detail.unread">
    @if ($placement === 'sidebar')
        {{-- The stock item cannot hide its badge from inside, so there is one item with it and one without --}}
        <div class="contents" x-show="unread" @style(['display: none' => ! $unread])>
            <x-ts-side-bar.item class="vms-inbox-nav" :text="__('inbox.inbox')" :route="route('frontend.inbox.index')" icon="phosphor.bell.light" :current="$current" badge-color="primary">
                <x-slot:badge><span x-text="unread">{{ $unread }}</span></x-slot:badge>
            </x-ts-side-bar.item>
        </div>
        <div class="contents" x-show="! unread" @style(['display: none' => $unread])>
            <x-ts-side-bar.item class="vms-inbox-nav" :text="__('inbox.inbox')" :route="route('frontend.inbox.index')" icon="phosphor.bell.light" :current="$current" />
        </div>
    @else
        <li>
            <a href="{{ route('frontend.inbox.index') }}" class="vms-shell-link vms-inbox-nav" @if ($current) aria-current="page" @endif wire:navigate>
                {{ __('inbox.inbox') }}
                <x-ts-badge color="primary" round xs x-show="unread" :style="$unread ? null : 'display: none'">
                    <span x-text="unread">{{ $unread }}</span>
                </x-ts-badge>
            </a>
        </li>
    @endif
</div>
