{{-- The activity widget, 15 entries a page. State comes from App\Features\Dashboard\Livewire\ActivityFeed. --}}
<div class="flex flex-col gap-5">
    @if ($state === 'loading')
        <p class="m-0 text-xs text-dark-500 dark:text-dark-400">{{ __('ui.loading_activity') }}</p>
    @elseif ($state === 'error')
        <p class="m-0 text-xs text-red-600" role="alert">{{ __('ui.activity_error') }}</p>
    @elseif ($state === 'empty')
        <p class="m-0 text-xs text-dark-500 dark:text-dark-400">{{ __('ui.no_activity') }}</p>
    @else
        <x-vms::feed.timeline :events="$events->items()" />
        @if ($events->hasPages())
            <nav class="vms-feed-pager flex justify-end gap-2" aria-label="{{ __('ui.activity') }}">
                @unless ($events->onFirstPage())
                    <x-ts-button type="button" sm flat :text="__('activity.previous')" wire:click="previousPage" />
                @endunless
                @if ($events->hasMorePages())
                    <x-ts-button type="button" sm flat :text="__('activity.next')" wire:click="nextPage" />
                @endif
            </nav>
        @endif
    @endif
</div>
