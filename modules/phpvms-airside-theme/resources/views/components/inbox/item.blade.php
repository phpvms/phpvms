@props(['item', 'line'])

{{--
  One notification. Props: item (DatabaseNotification), line (actor, ident, title, text, url, reason).
  The title link is stretched over the whole card; anything else clickable sits above it.
--}}
@php
    $actor = $line['actor'];
    $unread = $item->unread();
    [$icon, $tone] = match ($line['type']) {
        'comment'        => ['chat-circle', 'bg-primary-100 text-primary-700 dark:bg-primary-950 dark:text-primary-300'],
        'reply'          => ['arrow-bend-up-left', 'bg-primary-100 text-primary-700 dark:bg-primary-950 dark:text-primary-300'],
        'pirep_comment'  => ['note-pencil', 'bg-primary-100 text-primary-700 dark:bg-primary-950 dark:text-primary-300'],
        'report'         => ['flag', 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300'],
        'pirep_accepted' => ['check', 'bg-green-100 text-green-700 dark:bg-green-950 dark:text-green-300'],
        'pirep_rejected' => ['x', 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300'],
        'reaction'       => ['smiley', 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'],
        'bid_removed'    => ['calendar-x', 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'],
        'award', 'tour_completed' => [$line['type'] === 'award' ? 'trophy' : 'flag-checkered', 'bg-green-100 text-green-700 dark:bg-green-950 dark:text-green-300'],
        'rank'           => ['medal', 'bg-primary-100 text-primary-700 dark:bg-primary-950 dark:text-primary-300'],
        'tour_expired', 'bid_expired' => ['hourglass', 'bg-amber-100 text-amber-800 dark:bg-amber-950 dark:text-amber-300'],
        'bid_flight_deleted' => ['calendar-x', 'bg-red-100 text-red-700 dark:bg-red-950 dark:text-red-300'],
        default          => ['bell', 'bg-gray-100 text-dark-600 dark:bg-dark-700 dark:text-dark-200'],
    };

    // What the sentence names stands out: the writer, the flight, the award, tour or rank
    $bold = collect([$actor?->name_private, $line['ident'], ...array_values(\Illuminate\Support\Arr::only($item->data, ['award', 'tour', 'old', 'new']))])->filter()
        ->mapWithKeys(fn (string $part): array => [e($part) => '<strong class="font-bold">'.e($part).'</strong>'])
        ->all();
    $title = strtr(e($line['title']), $bold);
@endphp

<x-ts-card scope="airside.widget" @class(['vms-inbox-card relative pt-5.5', 'bg-primary-50/60 dark:bg-primary-500/10' => $unread])>
    <div class="flex items-start gap-3">
        @if ($actor)
            <span class="vms-inbox-media relative shrink-0">
                <x-ts-avatar :image="$actor->resolveAvatarUrl()" :text="mb_strtoupper(mb_substr($actor->name, 0, 2))" md />
                <span class="absolute -right-1 -bottom-1 grid size-5 place-items-center rounded-full ring-2 ring-white dark:ring-dark-800 {{ $tone }}" aria-hidden="true">
                    <x-ts-icon :name="'phosphor.'.$icon.'.bold'" class="size-3" />
                </span>
            </span>
        @else
            <span class="vms-inbox-media grid size-12 shrink-0 place-items-center rounded-full {{ $tone }}" aria-hidden="true">
                <x-ts-icon :name="'phosphor.'.$icon.'.bold'" class="size-5" />
            </span>
        @endif

        <div class="grid min-w-0 flex-1 grid-cols-1 gap-2">
            <div class="flex items-start gap-3">
                <p class="m-0 min-w-0 flex-1 text-sm leading-6 text-pretty wrap-anywhere">
                    <a href="{{ $line['url'] }}" @class([
                        'vms-inbox-title outline-hidden after:absolute after:inset-0 after:rounded-(--vms-radius-lg) focus-visible:after:ring-2 focus-visible:after:ring-primary-500 focus-visible:after:ring-inset',
                        'font-semibold text-dark-900 dark:text-dark-50' => $unread,
                        'text-dark-600 dark:text-dark-300' => ! $unread,
                    ])>{!! $title !!}</a>
                </p>
                <time class="shrink-0 text-xs leading-6 tabular-nums text-dark-500 dark:text-dark-400" datetime="{{ $item->created_at->toIso8601String() }}" title="{{ $item->created_at->isoFormat('LLLL z') }}">{{ $item->created_at->diffForHumans(short: true) }}</time>
            </div>

            @if ($line['text'] !== null)
                <blockquote class="vms-inbox-excerpt m-0 rounded-lg bg-gray-100 px-3 py-2 text-sm wrap-anywhere whitespace-pre-line text-dark-600 dark:bg-dark-900/60 dark:text-dark-300">{{ $line['text'] }}</blockquote>
            @endif
            @if (filled($line['reason']))
                <p class="vms-inbox-reason m-0 text-sm wrap-anywhere">{{ __('comments.reason') }}: {{ $line['reason'] }}</p>
            @endif

            @if ($unread)
                <div class="flex items-center justify-between gap-2">
                    <x-ts-badge :text="__('inbox.new')" color="primary" round xs />
                    <x-ts-button xs flat color="secondary" icon="phosphor.check.bold" class="relative z-10 after:absolute after:-inset-2" :text="__('inbox.mark_read')" wire:click="markRead('{{ $item->id }}')" />
                </div>
            @endif
        </div>
    </div>
</x-ts-card>
