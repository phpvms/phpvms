@props(['comment', 'editing'])

{{-- A comment's text, or the box that edits it. --}}
@if ($editing)
    <x-vms::comments.editor model="editBody" submit="saveEdit" cancel="cancelEdit" :label="__('comments.save')" :placeholder="__('comments.edit')"
        wire:key="edit-form-{{ $comment->id }}" x-data x-init="$nextTick(() => $el.querySelector('textarea').focus())" />
@else
    <div {{ $attributes->class('vms-comment-body text-sm leading-6 wrap-anywhere whitespace-pre-line') }}>{{ $comment->body }}</div>
@endif
