@props(['comment', 'user', 'canModerate', 'canDelete'])

{{-- A comment's kebab menu. Guests only get "Copy link". --}}
@php
    $url = route('frontend.pireps.show', $comment->pirep_id).'#comment-'.$comment->id;
    $canEdit = $user && $user->state === \App\Enums\UserState::ACTIVE && \App\Features\Comments\Actions\EditComment::editable($user, $comment);
@endphp
<x-ts-dropdown position="bottom-end" wire:key="comment-menu-{{ $comment->id }}">
    <x-slot:action>
        <x-ts-button.circle flat sm color="secondary" icon="phosphor.dots-three.bold" x-on:click="show = ! show" aria-label="{{ __('comments.actions') }}" class="relative after:absolute after:-inset-2" />
    </x-slot:action>

    @if ($canEdit)
        <x-ts-dropdown.items :text="__('comments.edit')" wire:click="edit({{ $comment->id }})" x-on:click="show = false" />
    @endif
    {{-- The clipboard API needs HTTPS; without it the link is offered to copy by hand --}}
    <x-ts-dropdown.items :text="__('comments.copy_link')" data-url="{{ $url }}" x-on:click="show = false; navigator.clipboard ? navigator.clipboard.writeText($el.closest('[data-url]').dataset.url).then(() => $wire.linkCopied()) : window.prompt({{ Js::from(__('comments.copy_link')) }}, $el.closest('[data-url]').dataset.url)" />
    @if ($user && $comment->user_id !== $user->id)
        <x-ts-dropdown.items :text="__('comments.report')" wire:click="ask('report', {{ $comment->id }})" />
    @endif
    @if ($user && ($comment->user_id === $user->id || $canDelete))
        <x-ts-dropdown.items :text="__('comments.delete')" wire:click="ask('delete', {{ $comment->id }})" />
    @endif
    @if ($canModerate)
        <x-ts-dropdown.items :text="__($comment->hidden_at ? 'comments.unhide' : 'comments.hide')" wire:click="ask('{{ $comment->hidden_at ? 'unhide' : 'hide' }}', {{ $comment->id }})" />
    @endif
</x-ts-dropdown>
