@props(['comment', 'canModerate', 'pilotId', 'size' => 'sm'])

{{-- Who wrote a comment and when. `pilotId` flew the PIREP and gets the "Author" badge. --}}
<div {{ $attributes->class('vms-comment-meta flex min-w-0 flex-1 items-center gap-2.5') }}>
    <x-ts-avatar :image="$comment->user->resolveAvatarUrl()" :text="mb_strtoupper(mb_substr($comment->user->name, 0, 2))" :xs="$size === 'xs'" :sm="$size === 'sm'" />
    <div class="flex min-w-0 flex-1 flex-wrap items-center gap-x-2 gap-y-1">
        <span class="vms-comment-author min-w-0 text-sm wrap-anywhere">
            <span class="font-semibold text-dark-900 dark:text-dark-50">{{ $comment->user->name_private }}</span>
            {{-- A stand-in for a removed account has no ident --}}
            @if ($comment->user->exists)
                <span class="text-dark-500 dark:text-dark-400">{{ $comment->user->ident }}</span>
            @endif
        </span>
        <span class="text-xs tabular-nums text-dark-500 dark:text-dark-400">
            <time datetime="{{ $comment->created_at->toIso8601String() }}" title="{{ $comment->created_at->isoFormat('LLLL z') }}">{{ $comment->created_at->diffForHumans(short: true) }}</time>
            @if ($comment->edited_at)
                · <span class="vms-comment-edited" title="{{ $comment->edited_at->isoFormat('LLLL z') }}">{{ __('comments.edited') }}</span>
            @endif
        </span>
        @if ($comment->user_id === $pilotId)
            <x-ts-badge color="secondary" light round xs :text="__('comments.author')" />
        @endif
        @if ($comment->hidden_at)
            <x-ts-badge color="amber" light round xs :text="__($canModerate ? 'comments.hidden' : 'comments.hidden_by_staff')" />
        @endif
    </div>
</div>
