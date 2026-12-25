@props(['comment'])

{{-- Opens the reply form of a thread. Pulled left by its own padding, so the word lines up with the comment text --}}
<div {{ $attributes->class('flex') }} wire:key="reply-link-{{ $comment->id }}">
    <x-ts-button flat sm color="secondary" :text="__('comments.reply')" wire:click="replyTo({{ $comment->id }})" class="vms-comment-reply-link relative -ml-2.25 after:absolute after:-inset-x-1 after:-inset-y-2" />
</div>
