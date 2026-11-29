{{--
    Report page header: Filament's own <x-filament-panels::header> markup (so the
    console hero styling in theme.css keeps applying) with the period and airline
    pickers dropped into the actions slot instead of Action buttons.
--}}
@php
    [$rangeStart, $rangeEnd] = $this->resolveRange();
    $breadcrumbs = filament()->hasBreadcrumbs() ? $this->getBreadcrumbs() : [];
@endphp

<header @class(['fi-header', 'fi-header-has-breadcrumbs' => $breadcrumbs])>
    <div>
        @if ($breadcrumbs)
            <x-filament::breadcrumbs :breadcrumbs="$breadcrumbs" />
        @endif

        <h1 class="fi-header-heading">
            {{ $this->getHeading() }}
        </h1>

        <p class="fi-header-subheading">
            {{ $rangeStart->format('j M Y') }} – {{ $rangeEnd->format('j M Y') }}
            · {{ $this->getAirlinesLabel() }}
        </p>
    </div>

    <div class="fi-header-actions-ctn fi-report-filters">
        @include('filament.reports.partials.filters')
    </div>
</header>
