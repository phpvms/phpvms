@props(['hook', 'record' => null])

{{--
  The button row next to a page title, with the addon buttons (SlotPage header). Props: hook (the page key),
  record (what the page is about). Slot: the page's own controls. Hidden while it holds nothing.
--}}
<div {{ $attributes->class('vms-page-actions flex flex-wrap items-center gap-2 not-has-[*]:hidden') }}>
    {{ $slot }}
    <x-render-hook :hook="new \App\Hooks\Slots\SlotPage(\App\Hooks\Slots\SlotPage::HEADER, $hook, $record)" />
</div>
