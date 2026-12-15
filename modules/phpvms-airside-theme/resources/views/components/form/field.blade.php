@props(['label', 'for' => null, 'error' => null, 'hint' => null, 'required' => false, 'inline' => false])

{{-- A labelled form row with its validation error. Props: label, for (control id), error (error-bag key), hint, required, inline (the admin Settings row: label and hint on the left, control on the right). Slot: the control. --}}
@if ($inline)
    <div {{ $attributes->class('grid items-center gap-x-6 gap-y-1.5 py-3.5 sm:grid-cols-[minmax(0,1fr)_minmax(0,20rem)]') }}>
        <div class="grid gap-0.5">
            {{-- A trailing asterisk is how x-ts-label marks a required field. --}}
            <x-ts-label :id="$for" :label="$label.($required ? ' *' : '')" />
            @if ($hint)
                <x-ts-hint :hint="$hint" />
            @endif
        </div>

        <div class="grid gap-1.5">
            {{ $slot }}

            @if ($error)
                <x-ts-error :property="$error" />
            @endif
        </div>
    </div>
@else
    <div {{ $attributes->class('grid content-start gap-1.5') }}>
        <label @if ($for) for="{{ $for }}" @endif class="text-[13px] font-medium">
            {{ $label }}
            @if ($required)
                <span aria-hidden="true">*</span>
            @endif
            @if ($hint)
                <span class="ml-1 font-normal">{{ $hint }}</span>
            @endif
        </label>

        {{ $slot }}

        @if ($error)
            @error($error)
                <p class="text-xs" role="alert">{{ $message }}</p>
            @enderror
        @endif
    </div>
@endif
