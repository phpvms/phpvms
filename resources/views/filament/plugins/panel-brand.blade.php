@php
    /** @var \Filament\Panel $current */
    $brandName ??= 'phpvms';
    // Null means no airline logo uploaded: the mark keeps its built-in artwork.
    $brandMark ??= null;
@endphp

{{--
    The console's brand: mark, product name and current panel, in the
    sidebar's top band. Static; the panel switcher lives in the topbar.
    Replaces the vendor logo, which theme.css hides.
--}}
<div class="fi-sidebar-top">
    <div class="fi-brandbtn">
        <span @class(['fi-brandbtn-mark', 'fi-brandmark-custom' => $brandMark !== null])>
            <img src="{{ $brandMark ?? asset('/assets/img/logo_blue.svg') }}" alt="" />
        </span>
        <span class="fi-brandbtn-text">
            <span class="fi-brandbtn-name">{{ $brandName }}</span>
            <span class="fi-brandbtn-panel">{{ $current->getId() === 'admin' ? __('common.administration') : \Illuminate\Support\Str::headline($current->getId()) }}</span>
        </span>
    </div>
</div>
