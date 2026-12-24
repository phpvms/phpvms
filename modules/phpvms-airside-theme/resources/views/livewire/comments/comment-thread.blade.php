{{--
  The PIREP comment thread, behaving like GitHub Discussions: one card per comment with its replies, then the composer.
  Variables: $user (null for a guest), $canRead, $threads (comments grouped by parent id, 0 for top level), $isStaff, $canModerate, $canDelete.
--}}
{{-- `hash` holds the linked comment, so its highlight outlives a poll --}}
<div
    @class(['vms-comments grid min-w-0 grid-cols-1 gap-4', 'hidden' => ! $canRead])
    @if ($canRead) wire:poll.visible.30s @endif
    x-data="{
        hash: window.location.hash,
        show() {
            this.hash = window.location.hash;
            // The cards are cloaked until Alpine is up, too late for the browser's own jump
            setTimeout(() => this.hash.startsWith('#comment-') && document.getElementById(this.hash.slice(1))?.scrollIntoView({ block: 'center' }), 100);
        },
    }"
    x-init="show()"
    x-on:hashchange.window="show()"
>
    @if ($canRead)
        <h2 class="m-0 text-base font-extrabold tracking-tight">{{ __('comments.comments') }}</h2>

        @foreach ($threads->get(0, []) as $comment)
            @php
                $placeholder = match (true) {
                    $comment->trashed() => 'was_deleted',
                    $comment->hidden_at && ! $isStaff && $comment->user_id !== $user?->id => 'was_hidden',
                    default => null,
                };
                $replies = $threads->get($comment->id, []);
            @endphp
            <div class="vms-comment min-w-0 scroll-mt-24 rounded-xl" id="comment-{{ $comment->id }}" wire:key="comment-{{ $comment->id }}"
                x-bind:class="{ 'ring-2 ring-primary-500': hash === '#comment-{{ $comment->id }}' }">
                <x-ts-card bordered shadowless round="xl">
                    @if (! $placeholder)
                        <x-slot:header>
                            <x-vms::comments.byline :$comment :$canModerate :$pilotId />
                            <x-vms::comments.menu :$comment :$user :$canModerate :$canDelete />
                        </x-slot:header>
                    @endif

                    @if ($placeholder)
                        <p class="vms-comment-placeholder m-0 text-sm text-dark-500 italic dark:text-dark-400">{{ __('comments.'.$placeholder) }}</p>
                    @else
                        <x-vms::comments.text :$comment :editing="$editingId === $comment->id" />
                    @endif

                    @if ($user || count($replies) > 0)
                        <x-slot:footer>
                            <div class="grid w-full min-w-0 grid-cols-1 gap-4">
                                @foreach ($replies as $reply)
                                    <div class="vms-comment-reply grid min-w-0 scroll-mt-24 grid-cols-1 gap-1 rounded-lg" id="comment-{{ $reply->id }}" wire:key="comment-{{ $reply->id }}"
                                        x-bind:class="{ 'bg-primary-50 ring-2 ring-primary-500 dark:bg-primary-950': hash === '#comment-{{ $reply->id }}' }">
                                        <div class="flex items-start gap-2">
                                            <x-vms::comments.byline :comment="$reply" :$canModerate :$pilotId size="xs" />
                                            <x-vms::comments.menu :comment="$reply" :$user :$canModerate :$canDelete />
                                        </div>
                                        <div class="min-w-0 pl-8.5">
                                            <x-vms::comments.text :comment="$reply" :editing="$editingId === $reply->id" />
                                        </div>
                                    </div>
                                @endforeach

                                @if ($user)
                                    @if ($replyingTo === $comment->id)
                                        <x-vms::comments.editor model="reply" submit="postReply" cancel="cancelReply" :label="__('comments.reply')" :placeholder="__('comments.write_reply')"
                                            wire:key="reply-form-{{ $comment->id }}" x-data x-init="$nextTick(() => $el.querySelector('textarea').focus())" />
                                    @else
                                        <div wire:key="reply-field-{{ $comment->id }}">
                                            <x-ts-input readonly :placeholder="__('comments.write_reply')" aria-label="{{ __('comments.write_reply') }}" x-on:focus="$wire.replyTo({{ $comment->id }})" />
                                        </div>
                                    @endif
                                @endif
                            </div>
                        </x-slot:footer>
                    @endif
                </x-ts-card>
            </div>
        @endforeach

        @if ($user)
            <div wire:key="comment-composer" class="min-w-0">
                <x-ts-card bordered shadowless round="xl">
                    <x-vms::comments.editor model="body" submit="post" :label="__('comments.comment')" :placeholder="__('comments.add')" />
                </x-ts-card>
            </div>
        @endif
    @endif
</div>
