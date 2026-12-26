@php
    /**
     * @var \Filament\Panel[] $panels
     * @var \Filament\Panel   $current
     */
    $panelLabel = static function (\Filament\Panel $panel): string {
        return $panel->getId() === 'admin'
            ? __('common.administration')
            : \Illuminate\Support\Str::headline($panel->getId());
    };

    $addonsUrl ??= null;
    // Addon icon URLs keyed by panel id; a panel without one shows initials.
    $panelIcons ??= [];
    // Null means no airline logo uploaded: the admin mark keeps its built-in
    // artwork.
    $brandMark ??= null;
    $addonLinks ??= [];
    $currentLink = collect($addonLinks)->firstWhere('current', true);

    // Colours for non-admin panel marks, from the v1 mockup; cycles if there
    // are more panels than colours. Keyed by panel id so the trigger and its
    // menu row get the same colour.
    $markColors = ['#6a4ddb', '#0e8585', '#b8365f'];
    $panelColors = [];
    foreach ($panels as $panel) {
        if ($panel->getId() !== 'admin') {
            $panelColors[$panel->getId()] = $markColors[count($panelColors) % count($markColors)];
        }
    }
    // Add-on links carry on the same colour cycle.
    foreach ($addonLinks as $i => $link) {
        $addonLinks[$i]['color'] = $markColors[(count($panelColors) + $i) % count($markColors)];
        if ($link['current']) {
            $currentLink = $addonLinks[$i];
        }
    }
@endphp

@capture($panelMark, $panel)
    @if ($panel->getId() === 'admin')
        <span @class(['fi-brandmenu-item-mark', 'fi-brandmark-custom' => $brandMark !== null])>
            <img src="{{ $brandMark ?? asset('/assets/img/logo_blue.svg') }}" alt="" />
        </span>
    @elseif (isset($panelIcons[$panel->getId()]))
        <span class="fi-brandmenu-item-mark fi-brandmark-custom">
            <img src="{{ $panelIcons[$panel->getId()] }}" alt="" />
        </span>
    @else
        <span class="fi-brandmenu-item-mark" style="background-color: {{ $panelColors[$panel->getId()] ?? $markColors[0] }}" aria-hidden="true">
            {{ mb_strtoupper(mb_substr($panelLabel($panel), 0, 2)) }}
        </span>
    @endif
@endcapture

@capture($linkMark, $link)
    @if ($link['icon'] !== null)
        <span class="fi-brandmenu-item-mark fi-brandmark-custom">
            <img src="{{ $link['icon'] }}" alt="" />
        </span>
    @else
        <span class="fi-brandmenu-item-mark" style="background-color: {{ $link['color'] }}" aria-hidden="true">
            {{ mb_strtoupper(mb_substr($link['title'], 0, 2)) }}
        </span>
    @endif
@endcapture

@capture($triggerContent, $withChevron = true)
    {{ $currentLink ? $linkMark($currentLink) : $panelMark($current) }}
    <span class="fi-panel-select-label">{{ $currentLink['title'] ?? $panelLabel($current) }}</span>
    @if ($withChevron)
        <x-filament::icon :icon="\Filafly\Icons\Phosphor\Enums\Phosphor::CaretDownLight" class="fi-brandbtn-chev" />
    @endif
@endcapture

{{--
    Panel switcher, a select-style box in the topbar ahead of search: shows the
    current panel and opens the list of panels plus the add-on manager. With a
    single accessible panel there is nothing to switch to, so the box renders
    static, without the chevron or dropdown.
--}}
<div class="fi-panel-select">
@if (count($panels) > 1 || $addonLinks !== [])
    <x-filament::dropdown placement="bottom-end" :offset="4" width="none" class="fi-brand-switcher">
        <x-slot name="trigger">
            <button
                type="button"
                class="fi-brandbtn"
                aria-label="{{ __('common.panels') }}: {{ $currentLink['title'] ?? $panelLabel($current) }}"
            >
                {{ $triggerContent() }}
            </button>
        </x-slot>

        <div class="fi-brandmenu-label">{{ __('common.panels') }}</div>

        @foreach ($panels as $panel)
            @php($isCurrent = $currentLink === null && $panel->getId() === $current->getId())
            <a
                href="{{ $panel->getUrl() ?? url($panel->getPath()) }}"
                class="fi-brandmenu-item"
                role="menuitem"
                tabindex="-1"
                @if ($isCurrent) aria-current="true" @endif
            >
                {{ $panelMark($panel) }}
                <span class="fi-brandmenu-item-text">
                    <strong>{{ $panelLabel($panel) }}</strong>
                    <span>{{ $panel->getId() === 'admin' ? __('filament.core_panel_description') : '/'.$panel->getPath() }}</span>
                </span>
                @if ($isCurrent)
                    <x-filament::icon :icon="\Filafly\Icons\Phosphor\Enums\Phosphor::CheckLight" class="fi-brandmenu-check" />
                @endif
            </a>
        @endforeach

        @foreach ($addonLinks as $link)
            <a
                href="{{ $link['url'] }}"
                class="fi-brandmenu-item"
                role="menuitem"
                tabindex="-1"
                @if ($link['current']) aria-current="true" @endif
            >
                {{ $linkMark($link) }}
                <span class="fi-brandmenu-item-text">
                    <strong>{{ $link['title'] }}</strong>
                    <span>/{{ $link['path'] }}</span>
                </span>
                @if ($link['current'])
                    <x-filament::icon :icon="\Filafly\Icons\Phosphor\Enums\Phosphor::CheckLight" class="fi-brandmenu-check" />
                @endif
            </a>
        @endforeach

        @if ($addonsUrl !== null)
            <a class="fi-brandmenu-foot" href="{{ $addonsUrl }}" role="menuitem" tabindex="-1">
                <x-filament::icon :icon="\Filafly\Icons\Phosphor\Enums\Phosphor::PuzzlePieceLight" />
                {{ __('common.manage_addons') }}
            </a>
        @endif
    </x-filament::dropdown>
@else
    <div class="fi-brandbtn">
        {{ $triggerContent(withChevron: false) }}
    </div>
@endif
</div>
