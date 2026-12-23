{{--
  The PIREP comment thread, laid out like GitHub Discussions: one box per comment with its replies, then the composer.
  Variables: $user (null for a guest), $canRead, $threads (comments grouped by parent id, 0 for top level), $isStaff, $canModerate, $canDelete.
--}}
<div @class(['vms-comments grid min-w-0 gap-4', 'hidden' => ! $canRead])>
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
            <div class="vms-comment flex items-start gap-3" id="comment-{{ $comment->id }}" wire:key="comment-{{ $comment->id }}">
                @if ($placeholder)
                    <x-ts-avatar text="–" sm />
                @else
                    <x-ts-avatar :image="$comment->user->resolveAvatarUrl()" :text="mb_strtoupper(mb_substr($comment->user->name, 0, 2))" sm />
                @endif

                {{-- No overflow-hidden: it would clip the menus --}}
                <div class="min-w-0 flex-1 rounded-md border border-gray-200 bg-white text-sm text-gray-800 dark:border-dark-700 dark:bg-dark-800 dark:text-dark-200">
                    @if ($placeholder)
                        <p class="vms-comment-placeholder m-0 rounded-md bg-gray-50 px-3 py-2 text-dark-500 italic dark:bg-dark-700/40 dark:text-dark-400">{{ __('comments.'.$placeholder) }}</p>
                    @else
                        <div class="flex items-center gap-2 rounded-t-md border-b border-gray-200 bg-gray-50 px-3 py-0.5 dark:border-dark-700 dark:bg-dark-700/40">
                            @include('livewire.comments.comment-byline', ['commented' => true])
                            @include('livewire.comments.comment-menu')
                        </div>
                        <div class="vms-comment-body px-3 py-3 break-words whitespace-pre-line">{{ $comment->body }}</div>
                    @endif

                    @if (count($replies) > 0)
                        <div class="divide-y divide-gray-200 border-t border-gray-200 bg-gray-50/60 dark:divide-dark-700 dark:border-dark-700 dark:bg-dark-900/30">
                            @foreach ($replies as $reply)
                                <div class="vms-comment-reply px-3 py-1.5" id="comment-{{ $reply->id }}" wire:key="comment-{{ $reply->id }}">
                                    <div class="flex items-center gap-2">
                                        <x-ts-avatar :image="$reply->user->resolveAvatarUrl()" :text="mb_strtoupper(mb_substr($reply->user->name, 0, 2))" xs />
                                        @include('livewire.comments.comment-byline', ['comment' => $reply, 'commented' => false])
                                        @include('livewire.comments.comment-menu', ['comment' => $reply])
                                    </div>
                                    <div class="vms-comment-body mt-1 pl-8 break-words whitespace-pre-line">{{ $reply->body }}</div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($user)
                        <div class="rounded-b-md border-t border-gray-200 bg-gray-50/60 px-3 py-2 dark:border-dark-700 dark:bg-dark-900/30">
                            @if ($replyingTo === $comment->id)
                                <form wire:submit="postReply" wire:key="reply-form-{{ $comment->id }}" class="vms-comment-composer grid justify-items-end gap-2" x-data x-init="$nextTick(() => $el.querySelector('textarea').focus())">
                                    <div class="w-full">
                                        <x-ts-textarea wire:model="reply" :placeholder="__('comments.write_reply')" aria-label="{{ __('comments.write_reply') }}" />
                                    </div>
                                    <div class="flex gap-2">
                                        <x-ts-button flat sm type="button" :text="__('comments.cancel')" wire:click="cancelReply" />
                                        <x-ts-button type="submit" sm :text="__('comments.reply')" loading="postReply" />
                                    </div>
                                </form>
                            @else
                                <div wire:key="reply-field-{{ $comment->id }}">
                                    <x-ts-input readonly :placeholder="__('comments.write_reply')" aria-label="{{ __('comments.write_reply') }}" x-on:focus="$wire.replyTo({{ $comment->id }})" />
                                </div>
                            @endif
                        </div>
                    @endif
                </div>
            </div>
        @endforeach

        @if ($user)
            <div class="flex items-start gap-3">
                <x-ts-avatar :image="$user->resolveAvatarUrl()" :text="mb_strtoupper(mb_substr($user->name, 0, 2))" sm />
                <form wire:submit="post" class="vms-comment-composer grid min-w-0 flex-1 justify-items-end gap-2 rounded-md border border-gray-200 bg-white p-2 dark:border-dark-700 dark:bg-dark-800">
                    <div class="w-full">
                        <x-ts-textarea wire:model="body" :placeholder="__('comments.add')" aria-label="{{ __('comments.add') }}" />
                    </div>
                    <x-ts-button type="submit" sm :text="__('comments.comment')" loading="post" />
                </form>
            </div>
        @endif
    @endif
</div>
