@props(['name' => null, 'label' => null, 'hook' => null, 'record' => null])

{{--
  Page root. Props: name (adds the class "vms-<name>", a hook for a VA's own CSS), label (aria-label).
  Slot: default = the page body. Pair with <x-vms::page.header> as the first child.
  Addon hooks: hook (the page key SlotPage gets; default name) and record (what the page is about).
--}}
<div {{ $attributes->class(['grid gap-6', $name ? 'vms-'.$name : null]) }} @if ($label) role="region" aria-label="{{ $label }}" @endif>
    <x-render-hook :hook="new \App\Hooks\Slots\SlotPage(\App\Hooks\Slots\SlotPage::TOP, $hook ?? $name, $record)" />
    {{ $slot }}
    <x-render-hook :hook="new \App\Hooks\Slots\SlotPage(\App\Hooks\Slots\SlotPage::BOTTOM, $hook ?? $name, $record)" />
</div>
