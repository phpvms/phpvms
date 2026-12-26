<div>
    <div class="grid gap-10">
        {{-- Authorized applications and active tokens are cards; the drawer creates a token. --}}
        <x-vms::form.section id="authorized-apps" :title="__('oauth.authorized_apps')" :description="__('airside.profile.authorized_apps_description')">
            @forelse ($this->connections->authorizedApps as $app)
                <div class="flex items-center justify-between gap-3 px-5 py-3.5" wire:key="app-{{ $app->clientId }}">
                    <div class="grid min-w-0 gap-0.5">
                        <span class="text-sm font-medium">{{ $app->name }}</span>
                        <span class="break-words font-mono text-xs text-dark-500 dark:text-dark-400">{{ implode(', ', $app->scopes) ?: __('airside.profile.no_scopes') }}</span>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <x-ts-badge color="slate" light :text="trans_choice('airside.profile.token_count', $app->tokenCount)" />
                        <x-ts-button sm outline color="red" type="button" data-prompt="{{ __('airside.profile.revoke_app_prompt', ['name' => $app->name]) }}" :data-confirm="__('oauth.revoke')" :data-keep="__('airside.bids.keep')" data-id="{{ $app->clientId }}" x-on:click="$tsui.interaction('dialog').wireable($wire.$id).question($escapeHtml($el.dataset.prompt)).confirm($el.dataset.confirm, 'revokeApp', $el.dataset.id).cancel($el.dataset.keep).send()">{{ __('oauth.revoke') }}</x-ts-button>
                    </div>
                </div>
            @empty
                <p class="m-0 px-5 py-4 text-[13px] text-dark-500 dark:text-dark-400">{{ __('airside.profile.no_authorized_apps') }}</p>
            @endforelse
        </x-vms::form.section>

        <x-vms::form.section id="active-tokens" :title="__('airside.profile.active_tokens')" :description="__('airside.profile.active_tokens_description')">
            <x-slot:actions>
                <x-ts-button sm icon="plus" type="button" x-on:click="$dispatch('api-connections.open')">{{ __('airside.profile.create_tokens') }}</x-ts-button>
            </x-slot:actions>

            @forelse ($this->connections->personalTokens as $token)
                <div class="flex items-center justify-between gap-3 px-5 py-3.5" wire:key="token-{{ $token->id }}">
                    <div class="grid min-w-0 gap-0.5">
                        <span class="text-sm font-medium">{{ $token->name }}</span>
                        <span class="break-words font-mono text-xs text-dark-500 dark:text-dark-400">{{ implode(', ', $token->scopes) ?: __('airside.profile.no_scopes') }}</span>
                    </div>
                    <x-ts-button sm outline color="red" type="button" data-prompt="{{ __('airside.profile.revoke_token_prompt', ['name' => $token->name]) }}" :data-confirm="__('oauth.revoke')" :data-keep="__('airside.bids.keep')" data-id="{{ $token->id }}" x-on:click="$tsui.interaction('dialog').wireable($wire.$id).question($escapeHtml($el.dataset.prompt)).confirm($el.dataset.confirm, 'revokeToken', $el.dataset.id).cancel($el.dataset.keep).send()">{{ __('oauth.revoke') }}</x-ts-button>
                </div>
            @empty
                <p class="m-0 px-5 py-4 text-[13px] text-dark-500 dark:text-dark-400">{{ __('airside.profile.no_tokens') }}</p>
            @endforelse
        </x-vms::form.section>
    </div>

    <x-vms::ui.drawer name="api-connections" wire:model="open" :title="__('airside.profile.create_a_token')" :description="__('airside.profile.create_token_description')">
        @if ($open)
            <div class="grid gap-5">
                @if ($plainTextToken)
                    <x-ts-alert color="green" light shadowless role="status" data-role="plain-text-token">
                        <p class="font-semibold">{{ __('airside.profile.copy_token') }}</p>
                        <p>{{ __('airside.profile.copy_token_note') }}</p>
                        <code class="mt-1 block break-all font-mono text-xs">{{ $plainTextToken }}</code>
                    </x-ts-alert>
                @endif

                <section class="grid gap-3" aria-label="{{ __('airside.profile.create_personal_token') }}">
                    <x-vms::form.field :label="__('oauth.token_name')" for="api_token_name" error="name" required>
                        <x-ts-input type="text" id="api_token_name" :placeholder="__('airside.profile.token_name_placeholder')" wire:model="name" invalidate />
                    </x-vms::form.field>

                    <fieldset class="grid gap-2">
                        <legend class="mb-1 text-[13px] font-medium">{{ __('oauth.select_scopes') }}</legend>
                        @foreach ($this->connections?->scopes ?? [] as $scope)
                            <div wire:key="scope-{{ $scope->value }}">
                                <x-ts-checkbox id="api-scope-{{ $scope->value }}" value="{{ $scope->value }}" wire:model="scopes">
                                    <x-slot:label>
                                        <span class="grid gap-0.5">
                                            <span class="font-mono text-[13px]">{{ $scope->value }}</span>
                                            <span class="text-xs">{{ $scope->label }}</span>
                                        </span>
                                    </x-slot:label>
                                </x-ts-checkbox>
                            </div>
                        @endforeach
                    </fieldset>

                    <div>
                        <x-ts-button sm type="button" wire:click="createToken" wire:loading.attr="disabled" wire:target="createToken">{{ __('oauth.create_token') }}</x-ts-button>
                    </div>
                </section>
            </div>
        @endif
    </x-vms::ui.drawer>
</div>
