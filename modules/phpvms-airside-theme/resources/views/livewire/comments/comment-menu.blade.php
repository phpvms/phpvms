{{-- A comment's kebab menu. Variables: $comment, $user, $canModerate, $canDelete. Guests get none. --}}
@if ($user)
    <x-ts-dropdown position="bottom-end" wire:key="comment-menu-{{ $comment->id }}">
        <x-slot:action>
            <x-ts-button.circle flat sm color="secondary" icon="phosphor.dots-three-vertical.bold" x-on:click="show = ! show" aria-label="{{ __('comments.actions') }}" />
        </x-slot:action>

        @if ($comment->user_id !== $user->id)
            <x-ts-dropdown.items :text="__('comments.report')" wire:click="ask('report', {{ $comment->id }})" />
        @endif
        @if ($comment->user_id === $user->id || $canDelete)
            <x-ts-dropdown.items :text="__('comments.delete')" wire:click="ask('delete', {{ $comment->id }})" />
        @endif
        @if ($canModerate)
            <x-ts-dropdown.items :text="__($comment->hidden_at ? 'comments.unhide' : 'comments.hide')" wire:click="ask('{{ $comment->hidden_at ? 'unhide' : 'hide' }}', {{ $comment->id }})" />
        @endif
    </x-ts-dropdown>
@endif
