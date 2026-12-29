{{-- Variables: $items (a page of notifications), $lines (actor, type, ident, title, text, url and staff-only reason, by notification id). --}}
@php($unread = \App\Features\Inbox\Inbox::unreadCount(auth()->user()))

<div class="vms-inbox mx-auto grid w-full max-w-3xl min-w-0 gap-6" wire:poll.visible.30s>
    <x-vms::page.header hook="inbox" :title="__('inbox.inbox')" :description="trans_choice('inbox.unread_count', $unread)">
        @if ($items->isNotEmpty())
            <x-slot:links>
                <div class="vms-inbox-actions flex flex-wrap gap-2">
                    <x-ts-button sm icon="phosphor.checks.bold" :text="__('inbox.mark_all_read')" wire:click="markAllRead" loading="markAllRead" :disabled="! $unread" />
                    <x-ts-button sm flat color="secondary" :text="__('inbox.clear')" wire:click="askClear" />
                </div>
            </x-slot:links>
        @endif
    </x-vms::page.header>

    @if ($items->isEmpty() && $items->onFirstPage())
        <x-vms::ui.empty icon="bell" :title="__('inbox.empty')" />
    @else
        @foreach ($items->getCollection()->groupBy(fn ($item) => $item->created_at->isToday() ? 'today' : 'earlier') as $group => $grouped)
            <section class="grid min-w-0 gap-2" wire:key="inbox-group-{{ $group }}" aria-labelledby="inbox-group-{{ $group }}">
                <h2 id="inbox-group-{{ $group }}" class="m-0 px-1.5 text-sm font-semibold text-dark-500 dark:text-dark-400">{{ __('inbox.'.$group) }}</h2>
                <ul class="m-0 grid min-w-0 grid-cols-1 list-none gap-2 p-0">
                    @foreach ($grouped as $item)
                        <li class="vms-inbox-item min-w-0" wire:key="inbox-{{ $item->id }}" @if ($item->unread()) data-unread @endif>
                            <x-vms::inbox.item :item="$item" :line="$lines[$item->id]" />
                        </li>
                    @endforeach
                </ul>
            </section>
        @endforeach

        @if ($items->hasPages())
            <div class="vms-inbox-pages flex justify-between gap-2">
                <x-ts-button sm flat :text="__('inbox.previous')" wire:click="previousPage" :disabled="$items->onFirstPage()" />
                <x-ts-button sm flat :text="__('inbox.next')" wire:click="nextPage" :disabled="! $items->hasMorePages()" />
            </div>
        @endif
    @endif
</div>
