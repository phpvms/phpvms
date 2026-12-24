{{--
    Report page header: Filament's own <x-filament-panels::header> markup (so the
    console hero styling in theme.css keeps applying) with the period and airline
    pickers dropped into the actions slot instead of Action buttons.

    Optional, for pages that add a picker of their own (Finances): $extraFilters
    names a view rendered after the shared pickers, and $subheadingSuffix is
    appended to the subheading.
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
            @if (filled($subheadingSuffix ?? null))
                · {{ $subheadingSuffix }}
            @endif
        </p>
    </div>

    <div class="fi-header-actions-ctn fi-report-filters">
        @include('filament.reports.partials.filters')

        @if (filled($extraFilters ?? null))
            @include($extraFilters)
        @endif
    </div>
</header>
