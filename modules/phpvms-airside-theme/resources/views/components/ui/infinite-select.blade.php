@props([
    'name',
    'label' => null,
    'id' => null,
    'url',
    'params' => [],
    'valueField' => 'id',
    'labelField' => 'name',
    'perPage' => 25,
    'placeholder' => null,
    'initial' => null,
])

{{--
  A select that pages its options from a paginated JSON endpoint as the user scrolls and searches. Props: name,
  label, id, url (GET, Laravel paginated resource), params (extra query), valueField, labelField, perPage (sent as
  `limit`), placeholder, initial (['value' =>, 'label' =>] for the selected option).
  It is a real <select>, so a plain form POST carries the value. Other attributes go on the <select>; class on the wrapper.
  changeParams({ … }) in this scope searches with other params and drops a choice that is no longer an option.
  The behaviour is airside's infiniteSelect (resources/js/airside/infinite-select.ts).
--}}
@php
    $id ??= $name;
    $invalid = $errors->has($name);
@endphp
<div wire:ignore
     {{ $attributes->only('class')->class(['vms-infinite-select grid min-w-0', 'vms-invalid' => $invalid]) }}
     x-data="infiniteSelect(@js([
         'url' => $url,
         'params' => $params,
         'valueField' => $valueField,
         'labelField' => $labelField,
         'perPage' => $perPage,
         'placeholder' => $placeholder ?? __('airside.common.select_option'),
         'initial' => $initial,
         'errorText' => __('airside.common.options_failed'),
     ]))">
    @if ($label)
        <x-ts-label :$id :$label :error="$invalid" />
    @endif
    <div class="relative">
        <select x-ref="select" name="{{ $name }}" id="{{ $id }}" @if ($invalid) aria-invalid="true" @endif {{ $attributes->except('class') }}></select>
        <x-ts-icon name="chevron-up-down" class="vms-infinite-select-chevron" />
    </div>
    <p x-show="error" x-cloak x-text="error" role="alert" class="text-xs text-red-600 dark:text-red-400"></p>
    <x-ts-error :property="$name" />
</div>
