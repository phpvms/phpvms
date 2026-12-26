{{-- The pilot's linked sign-in accounts. Variables: $connections (list of ProfileConnectionData). --}}
<div @class(['hidden' => count($connections) === 0])>
    @if (count($connections))
        <x-ts-card :aria-label="__('airside.profile.connected_accounts')">
            <x-slot:header>
        <div class="grid gap-0.5"><h2 class="text-sm font-semibold">{{ __('airside.profile.connected_accounts') }}</h2><p class="text-xs font-normal text-dark-500 dark:text-dark-400">{{ __('airside.profile.connected_accounts_description') }}</p></div>
    </x-slot:header>
            <ul class="grid gap-3">
                @foreach ($connections as $connection)
                    <li class="flex flex-wrap items-center justify-between gap-3" wire:key="connection-{{ $connection->connectionId }}">
                        <div class="grid gap-1">
                            <span class="text-[13px] font-medium">{{ $connection->displayName }}</span>
                            <span class="flex flex-wrap items-center gap-2">
                                <x-ts-badge :color="$connection->linked ? 'green' : 'slate'" light :text="$connection->linked ? __('auth.oauth_connected') : __('auth.oauth_not_connected')" />
                                @if ($connection->providerUserId)
                                    <span class="font-mono text-xs">{{ $connection->providerUserId }}</span>
                                @endif
                            </span>
                        </div>

                        @if ($connection->linked)
                            <x-ts-button sm outline color="red" type="button" data-prompt="{{ __('airside.profile.unlink_prompt', ['provider' => $connection->displayName]) }}" :data-confirm="__('airside.profile.unlink')" :data-keep="__('airside.bids.keep')" data-connection="{{ $connection->connectionId }}" x-on:click="$tsui.interaction('dialog').wireable($wire.$id).question($escapeHtml($el.dataset.prompt)).confirm($el.dataset.confirm, 'unlink', $el.dataset.connection).cancel($el.dataset.keep).send()">{{ __('airside.profile.unlink') }}</x-ts-button>
                        @elseif ($connection->linkable)
                            <x-ts-button sm outline href="{{ url('/oauth/'.rawurlencode($connection->connectionId).'/redirect?intent=link') }}">{{ __('airside.profile.link') }}</x-ts-button>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ts-card>
    @endif
</div>
