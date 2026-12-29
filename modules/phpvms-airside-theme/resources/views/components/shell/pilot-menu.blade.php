@props(['shell', 'topbar' => false])

{{--
  The account menu: account entries and the theme switch. The trigger sits in the
  sidebar footer, or at the right end of the top bar (`topbar`); the entries are the same.
--}}
@php($user = $shell->user())

<x-ts-dropdown :position="$topbar ? 'bottom-end' : 'top-start'" width="sm" scope="airside.pilot-menu">
    <x-slot:action>
        {{-- On the collapsed rail only the avatar shows; the store is TallStackUI's sidebar state. --}}
        <x-ts-button flat color="slate" round
            x-on:click="show = !show"
            x-bind:aria-expanded="show ? 'true' : 'false'"
            aria-haspopup="menu"
            :aria-label="$user ? __('airside.shell.account_menu_for', ['name' => $user['name']]) : __('airside.shell.account_menu')"
            :class="\Illuminate\Support\Arr::toCssClasses([
                'vms-shell-account justify-start! gap-3! text-left',
                'ml-auto w-fit p-1.5! pr-3! hover:bg-gray-100! dark:hover:bg-dark-900!' => $topbar,
                'w-full p-2! hover:bg-white/60! dark:hover:bg-dark-800/60!' => ! $topbar,
            ])">
            <x-ts-avatar :image="$user['avatar'] ?? null" :text="$user ? mb_strtoupper(mb_substr($user['name'], 0, 2)) : '?'" sm />
            <span @class(['min-w-0 leading-tight', 'hidden sm:block' => $topbar, 'flex-1' => ! $topbar]) @unless ($topbar) x-show="! $store['tsui.side-bar'].collapsed" @endunless>
                <span class="block truncate text-sm font-semibold text-dark-900 dark:text-dark-50">{{ $user['name'] ?? __('ui.role_pilot') }}</span>
                @if ($user)
                    <span class="block truncate font-mono text-xs text-dark-400">{{ collect([$user['ident'], $user['callsign']])->filter()->implode(' · ') }}</span>
                @endif
            </span>
        </x-ts-button>
    </x-slot:action>

    <x-slot:header>
        <div class="px-2 py-1">
            <p class="mb-1 text-xs text-dark-500 dark:text-dark-400">{{ __('ui.theme') }}</p>
            <x-ts-theme-switch block xs />
        </div>
    </x-slot:header>

    @if ($user)
        @if ($shell->canAccessAdmin())
            {{-- A different app: a full load, not wire:navigate. --}}
            <x-ts-dropdown.items :text="__('ui.go_to_admin')" icon="phosphor.gear.light" :href="\Filament\Facades\Filament::getPanel('admin')->getUrl()" />
        @endif
        <x-ts-dropdown.items :text="__('common.profile')" icon="phosphor.user.light" :href="url('/profile')" navigate />
        <x-render-hook :hook="new \App\Hooks\Slots\SlotMenuItems(\App\Hooks\Slots\SlotMenuItems::ACCOUNT, auth()->user())" />
        <x-ts-dropdown.items :text="__('ui.sign_out')" icon="phosphor.sign-out.light" :href="url('/logout')" separator />
    @else
        <x-ts-dropdown.items :text="__('ui.sign_in')" icon="phosphor.sign-in.light" :href="url('/login')" />
    @endif
</x-ts-dropdown>
