@props(['shell'])

{{--
  TallStackUI's toast stack, fed two ways: the redirect's flash messages
  (plain session success/error, and every laracasts notifier message) and the
  theme-agnostic `toast` browser event a Livewire component dispatches with
  `$this->dispatch('toast', kind: 'success'|'error', text: '...')`.

  The toast renders its title with x-html, so every message is HTML-escaped
  first: the flash on the server, the event text through the $escapeHtml magic.
--}}
@php($flash = $shell->flash())

<x-ts-toast />
<x-ts-dialog />

<div
    x-data
    x-on:toast.window="$tsui.interaction('toast')[$event.detail.kind === 'error' ? 'error' : 'success']($escapeHtml($event.detail.text)).send()"
    x-init="
        @foreach ($shell->notifications() as $notice)
            $tsui.interaction('toast').{{ match ($notice['level']) { 'success' => 'success', 'danger' => 'error', 'warning' => 'warning', default => 'info' } }}(@js(e($notice['message']))).send();
        @endforeach
        {{-- wire:navigate restores this DOM on Back, which would run x-init again. --}}
        $el.removeAttribute('x-init');
    "
    data-flash-success="{{ $flash['success'] }}"
    data-flash-error="{{ $flash['error'] }}"
></div>
