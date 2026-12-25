@props(['events'])

{{--
  The activity feed: one line per entry, a muted icon on a light rail, the sentence, and the time on the right.
  Prop: events (list of App\Http\Data\ActivityEventData). The time links to the entry's permalink, the target to
  its own page where one exists, and the pilot's name (on VA-wide lists) to their profile.
  Hook classes: vms-feed (the list), vms-feed-item (one entry).
--}}
@php

    app(\App\Features\Reactions\Queries\ReactionSummaries::class)->preload('feed_entry', collect($events)->pluck('id')->all(), auth()->user());
@endphp

<ol {{ $attributes->class('vms-feed m-0 flex list-none flex-col p-0') }}>
    @foreach ($events as $event)
        <li wire:key="activity-{{ $event->id }}" class="vms-feed-item relative flex items-start gap-3 pb-6 last:pb-0">
            @unless ($loop->last)
                <span class="absolute top-10 bottom-2 left-4 w-px bg-dark-200 dark:bg-dark-600" aria-hidden="true"></span>
            @endunless

            <span class="flex size-8 shrink-0 items-center justify-center text-dark-500 dark:text-dark-400">
                <x-ts-icon :name="$event->icon" class="size-5" />
            </span>

            <div class="grid min-w-0 flex-1 grid-cols-1 gap-1.5 pt-1.5">
            <p class="m-0 min-w-0 truncate text-sm">
                @if ($event->actor)
                    <a href="{{ $event->actorUrl }}" class="font-medium hover:underline">{{ $event->actor }}</a>
                @endif
                <span class="text-dark-500 dark:text-dark-400">{{ $event->actor ? $event->action : ucfirst($event->action) }}</span>
                @if ($event->targetUrl)
                    <a href="{{ $event->targetUrl }}" class="font-medium hover:underline">{{ $event->target }}</a>
                @elseif ($event->target !== '')
                    <span class="font-medium">{{ $event->target }}</span>
                @endif
                @if ($event->subtitle)
                    <span class="text-dark-500 dark:text-dark-400">· {{ $event->subtitle }}</span>
                @endif
            </p>
            <livewire:reactions::reaction-bar type="feed_entry" :target="$event->id" :key="'reactions-feed-'.$event->id" />
            </div>

            <a href="{{ $event->url }}" title="{{ __('activity.permalink') }}" class="shrink-0 pt-1.5 text-xs leading-5 text-dark-500 hover:underline dark:text-dark-400">
                <time datetime="{{ $event->timestamp }}">{{ \App\Features\Dashboard\Livewire\ActivityFeed::timeAgo($event->timestamp) }}</time>
            </a>
        </li>
    @endforeach
</ol>
