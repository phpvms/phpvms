@props(['model', 'submit', 'label', 'placeholder', 'cancel' => null, 'note' => null])

{{-- A text box that posts with its button or Cmd/Ctrl+Enter. `model` is the Livewire property it edits. --}}
<form wire:submit="{{ $submit }}" {{ $attributes->class('vms-comment-composer grid justify-items-end gap-2') }}>
    <div class="w-full">
        <x-ts-textarea wire:model="{{ $model }}" :placeholder="$placeholder" aria-label="{{ $placeholder }}"
            x-on:keydown.meta.enter.prevent="! $event.repeat && $el.value.trim() && $el.form.requestSubmit()"
            x-on:keydown.ctrl.enter.prevent="! $event.repeat && $el.value.trim() && $el.form.requestSubmit()" />
    </div>
    <div class="flex w-full flex-wrap items-center justify-end gap-2">
        {{-- Who will read it. Wraps above the button when the line is too narrow --}}
        @if ($note)
            <p class="vms-comment-note m-0 min-w-0 flex-1 basis-52 text-xs text-pretty text-dark-500 dark:text-dark-400">{{ $note }}</p>
        @endif
        @if ($cancel)
            <x-ts-button flat sm type="button" :text="__('comments.cancel')" wire:click="{{ $cancel }}" />
        @endif
        {{-- On a fieldset: Livewire re-enables a form's buttons after each request, undoing a binding on the button --}}
        <fieldset class="contents" x-bind:disabled="! $wire.{{ $model }}.trim()">
            <x-ts-button type="submit" sm :text="$label" />
        </fieldset>
    </div>
</form>
