{{--
  The PIREP comment thread, behaving like GitHub Discussions: one card per comment with its replies, then the composer.
  Variables: $user (null for a guest), $canRead, $threads (comments grouped by parent id, 0 for top level), $isStaff, $canModerate, $canDelete, $guestsCanRead, $tabbed.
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
        {{-- In tabs, the tab is the title --}}
        @unless ($tabbed)
            <h2 class="m-0 text-base font-extrabold tracking-tight">{{ __('comments.comments') }}</h2>
        @endunless

        @php

            app(\App\Features\Reactions\Queries\ReactionSummaries::class)->preload('comment', $threads->flatten()->pluck('id')->all(), $user);
        @endphp

        @foreach ($threads->get(0, []) as $comment)
            @php
                $placeholder = match (true) {
                    $comment->trashed() => 'was_deleted',
                    $comment->hidden_at && ! $isStaff && $comment->user_id !== $user?->id => 'was_hidden',
                    default => null,
                };
                $replies = $threads->get($comment->id, []);
                $replying = $user && $replyingTo === $comment->id;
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

                    {{-- With no replies there is no footer, so the link sits under the text, after the reactions --}}
                    @if (! $placeholder)
                        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2">
                            <livewire:reactions::reaction-bar type="comment" :target="$comment->id" :key="'reactions-comment-'.$comment->id" />
                            @if ($user && ! $replying && count($replies) === 0)
                                <x-vms::comments.reply-link :$comment />
                            @endif
                        </div>
                    @elseif ($user && ! $replying && count($replies) === 0)
                        <x-vms::comments.reply-link :$comment class="mt-2" />
                    @endif

                    @if ($replying || count($replies) > 0)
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
                                        <div class="min-w-0 pt-1 pl-8.5">
                                            <livewire:reactions::reaction-bar type="comment" :target="$reply->id" :key="'reactions-comment-'.$reply->id" />
                                        </div>
                                    </div>
                                @endforeach

                                @if ($replying)
                                    <x-vms::comments.editor model="reply" submit="postReply" cancel="cancelReply" :label="__('comments.reply')" :placeholder="__('comments.write_reply')"
                                        wire:key="reply-form-{{ $comment->id }}" x-data x-init="$nextTick(() => $el.querySelector('textarea').focus())" />
                                @elseif ($user)
                                    <x-vms::comments.reply-link :$comment />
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
                    <x-vms::comments.editor model="body" submit="post" :label="__('comments.comment')" :placeholder="__('comments.add')" :note="__($guestsCanRead ? 'comments.public_to_anyone' : 'comments.public_to_members')" />
                </x-ts-card>
            </div>
        @endif
    @endif
</div>
