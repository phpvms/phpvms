<div>
    <div class="grid gap-10">
        {{-- Authorized applications and active tokens are cards; the drawer creates a token. --}}
        <x-vms::form.section id="authorized-apps" title="Authorized applications" description="Applications you signed in to with your phpvms account.">
            @forelse ($this->connections->authorizedApps as $app)
                <div class="flex items-center justify-between gap-3 px-5 py-3.5" wire:key="app-{{ $app->clientId }}">
                    <div class="grid min-w-0 gap-0.5">
                        <span class="text-sm font-medium">{{ $app->name }}</span>
                        <span class="break-words font-mono text-xs text-dark-500 dark:text-dark-400">{{ implode(', ', $app->scopes) ?: 'No scopes' }}</span>
                    </div>
                    <div class="flex shrink-0 items-center gap-2">
                        <x-ts-badge color="slate" light :text="$app->tokenCount.' '.($app->tokenCount === 1 ? 'token' : 'tokens')" />
                        <x-ts-button sm outline color="red" type="button" data-prompt="{{ 'Revoke access for '.$app->name.'?' }}" data-confirm="Revoke" data-keep="Keep" data-id="{{ $app->clientId }}" x-on:click="$tsui.interaction('dialog').wireable($wire.$id).question($escapeHtml($el.dataset.prompt)).confirm($el.dataset.confirm, 'revokeApp', $el.dataset.id).cancel($el.dataset.keep).send()">Revoke</x-ts-button>
                    </div>
                </div>
            @empty
                <p class="m-0 px-5 py-4 text-[13px] text-dark-500 dark:text-dark-400">No applications have been authorized.</p>
            @endforelse
        </x-vms::form.section>

        <x-vms::form.section id="active-tokens" title="Active tokens" description="Personal access tokens for your own scripts or ACARS client.">
            <x-slot:actions>
                <x-ts-button sm icon="plus" type="button" x-on:click="$dispatch('api-connections.open')">Create Tokens</x-ts-button>
            </x-slot:actions>

            @forelse ($this->connections->personalTokens as $token)
                <div class="flex items-center justify-between gap-3 px-5 py-3.5" wire:key="token-{{ $token->id }}">
                    <div class="grid min-w-0 gap-0.5">
                        <span class="text-sm font-medium">{{ $token->name }}</span>
                        <span class="break-words font-mono text-xs text-dark-500 dark:text-dark-400">{{ implode(', ', $token->scopes) ?: 'No scopes' }}</span>
                    </div>
                    <x-ts-button sm outline color="red" type="button" data-prompt="{{ 'Revoke '.$token->name.'? Anything using it stops working.' }}" data-confirm="Revoke" data-keep="Keep" data-id="{{ $token->id }}" x-on:click="$tsui.interaction('dialog').wireable($wire.$id).question($escapeHtml($el.dataset.prompt)).confirm($el.dataset.confirm, 'revokeToken', $el.dataset.id).cancel($el.dataset.keep).send()">Revoke</x-ts-button>
                </div>
            @empty
                <p class="m-0 px-5 py-4 text-[13px] text-dark-500 dark:text-dark-400">No personal tokens yet.</p>
            @endforelse
        </x-vms::form.section>
    </div>

    <x-vms::ui.drawer name="api-connections" wire:model="open" title="Create a token" description="Use the API from your own scripts or ACARS client. Choose only the scopes you need.">
        @if ($open)
            <div class="grid gap-5">
                @if ($plainTextToken)
                    <x-ts-alert color="green" light shadowless role="status" data-role="plain-text-token">
                        <p class="font-semibold">Copy this token now</p>
                        <p>It is shown once and cannot be retrieved again.</p>
                        <code class="mt-1 block break-all font-mono text-xs">{{ $plainTextToken }}</code>
                    </x-ts-alert>
                @endif

                <section class="grid gap-3" aria-label="Create a personal access token">
                    <x-vms::form.field label="Token name" for="api_token_name" error="name" required>
                        <x-ts-input type="text" id="api_token_name" placeholder="My ACARS client" wire:model="name" invalidate />
                    </x-vms::form.field>

                    <fieldset class="grid gap-2">
                        <legend class="mb-1 text-[13px] font-medium">Select scopes</legend>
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
                        <x-ts-button sm type="button" wire:click="createToken" wire:loading.attr="disabled" wire:target="createToken">Create token</x-ts-button>
                    </div>
                </section>
            </div>
        @endif
    </x-vms::ui.drawer>
</div>
