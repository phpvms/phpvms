{{-- Who wrote a comment, and when. Variables: $comment, $canModerate, $commented (the top comment says "commented"). --}}
<div class="vms-comment-meta flex min-w-0 flex-1 flex-wrap items-center gap-x-1.5">
    <span class="vms-comment-author">
        <span class="font-semibold">{{ $comment->user->name_private }}</span> ({{ $comment->user->ident }})
    </span>
    <span class="text-xs text-dark-500 dark:text-dark-400">
        {{ $commented ? __('comments.commented') : '' }}
        <time datetime="{{ $comment->created_at->toIso8601String() }}" title="{{ $comment->created_at->isoFormat('LLLL z') }}">{{ $comment->created_at->diffForHumans(short: true) }}</time>
    </span>
    @if ($comment->hidden_at)
        <x-ts-badge color="amber" light xs :text="__($canModerate ? 'comments.hidden' : 'comments.hidden_by_staff')" />
    @endif
</div>
