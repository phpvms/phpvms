<div>
    <x-vms::form.section id="api-access" :title="__('airside.profile.api_access')" :description="__('airside.profile.api_access_description')">
        <div class="px-5 py-4">
            <x-ts-alert color="primary" light shadowless role="status">
                <strong>{{ __('airside.profile.legacy_key') }}</strong>
                {{ __('airside.profile.legacy_key_note') }}
            </x-ts-alert>
        </div>

        <div class="grid items-center gap-x-6 gap-y-1.5 px-5 py-3.5 sm:grid-cols-[minmax(0,1fr)_auto]" x-data="{ revealed: false }">
            <div class="grid gap-0.5">
                <x-ts-label :label="__('airside.profile.api_key')" />
                <x-ts-hint :hint="__('airside.profile.api_key_hint')" />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($this->apiKey)
                    <code class="break-all rounded-md bg-gray-50 px-3 py-1.5 font-mono text-[13px] dark:bg-dark-900/40" x-show="revealed" x-cloak>{{ $this->apiKey }}</code>
                @endif
                <code class="rounded-md bg-gray-50 px-3 py-1.5 font-mono text-[13px] dark:bg-dark-900/40" @if ($this->apiKey) x-show="! revealed" @endif>••••••••••••••••••••</code>

                <x-ts-button sm light type="button" :disabled="! $this->apiKey" x-on:click="revealed = ! revealed">
                    <span x-text="revealed ? @js(__('airside.profile.hide')) : @js(__('airside.profile.show'))">{{ __('airside.profile.show') }}</span>
                </x-ts-button>
            </div>
        </div>

        <x-slot:footer>
            <x-ts-button sm outline color="amber" type="button" :data-prompt="__('airside.profile.regenerate_prompt')" :data-confirm="__('airside.profile.regenerate')" :data-keep="__('airside.bids.keep')" x-on:click="$tsui.interaction('dialog').wireable($wire.$id).question($escapeHtml($el.dataset.prompt)).confirm($el.dataset.confirm, 'regenerate').cancel($el.dataset.keep).send()">{{ __('airside.profile.regenerate_api_key') }}</x-ts-button>
        </x-slot:footer>
    </x-vms::form.section>
</div>
