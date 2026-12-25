{{--
  The staff comments on a PIREP: one flat conversation, then the composer.
  Variables: $comments (PirepComment with user, oldest first), $pilotId.
--}}
<div class="vms-staff-comments grid min-w-0 grid-cols-1 gap-4" wire:poll.visible.30s>
    @foreach ($comments as $comment)
        <div class="vms-staff-comment min-w-0" wire:key="staff-comment-{{ $comment->id }}">
            <x-ts-card bordered shadowless round="xl">
                <x-slot:header>
                    <x-vms::comments.byline :$comment :can-moderate="false" :$pilotId />
                </x-slot:header>

                <x-vms::comments.text :$comment :editing="false" />
            </x-ts-card>
        </div>
    @endforeach

    <div wire:key="staff-comment-composer" class="min-w-0">
        <x-ts-card bordered shadowless round="xl">
            <x-vms::comments.editor model="body" submit="post" :label="__('comments.comment')" :placeholder="__('comments.add')" :note="__('comments.staff_comments_private')" />
        </x-ts-card>
    </div>
</div>
