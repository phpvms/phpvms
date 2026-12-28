@props(['shell'])

{{--
  The sidebar: brand, the admin-managed menu, and the pilot menu in the footer.
  `collapsible` turns on the rail toggle, drawn in the footer (TallStackUI keeps
  the open state in localStorage under `side-bar`); `navigate-hover` puts
  wire:navigate.hover on every in-app item (prefetch on hover); external and
  new-window links use `href`, which the item renders as a plain anchor.
--}}
@php
    $branding = app(\App\Support\Branding::class);
    $rows = \Modules\PhpvmsAirsideTheme\Support\NavigationRows::build($shell->navigation(), request());
    $activeKeys = collect($rows)->filter(fn (array $row): bool => $row['active'])->pluck('key')->all();
    $menu = array_values($shell->navigation());
    $dashboard = \Modules\PhpvmsAirsideTheme\Support\NavigationRows::dashboardIndex($menu, request()->getSchemeAndHttpHost());
@endphp

<x-ts-side-bar navigate-hover collapsible>
    <x-slot:brand>
        <x-vms::shell.brand :shell="$shell" class="mt-2 mb-5 h-12 px-4" />
    </x-slot:brand>

    <x-slot:brand-collapsed>
        <a href="{{ url('/') }}" class="mt-2 mb-5 flex h-12 w-full items-center px-4" wire:navigate aria-label="{{ $shell->appName() }}">
            <img src="{{ $branding->logo(52) }}" alt="" aria-hidden="true" class="size-8 object-contain" />
        </a>
    </x-slot:brand-collapsed>

    @if ($dashboard === null && auth()->check())
        <x-vms::shell.inbox placement="sidebar" />
    @endif
    @foreach ($menu as $index => $item)
        <x-vms::shell.sidebar-item :item="$item" :key="(string) $index" :active-keys="$activeKeys" />
        @if ($index === $dashboard && auth()->check())
            <x-vms::shell.inbox placement="sidebar" />
        @endif
    @endforeach

    <x-render-hook :hook="new \App\Hooks\Slots\SlotMenuItems(\App\Hooks\Slots\SlotMenuItems::SIDEBAR, auth()->user())" />

    <x-slot:footer>
        {{-- The rail toggle sits beside the account menu; on the collapsed rail it stacks above the avatar. Desktop only: below md the header's menu button opens the sidebar. --}}
        <div class="flex items-center gap-1" x-bind:class="$store['tsui.side-bar'].collapsed && 'flex-col-reverse'">
            <div class="w-full min-w-0 flex-1">
                <x-vms::shell.pilot-menu :shell="$shell" />
            </div>
            {{-- Desktop only: the wrapper carries the breakpoint so the button keeps TallStackUI's own display. --}}
            <div class="hidden shrink-0 md:flex">
                <x-ts-button color="secondary" flat round xs type="button" x-show="$store['tsui.side-bar'].collapsible" x-cloak x-on:click="$store['tsui.side-bar'].toggle()" x-bind:aria-expanded="! $store['tsui.side-bar'].collapsed" :aria-label="__('airside.shell.toggle_sidebar')" class="vms-shell-item size-10">
                    <x-vms::ui.icon name="sidebar-simple" class="vms-shell-icon size-5" />
                </x-ts-button>
            </div>
        </div>
    </x-slot:footer>
</x-ts-side-bar>
