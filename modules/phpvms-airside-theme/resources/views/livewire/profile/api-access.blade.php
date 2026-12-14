<div>
    <x-vms::form.section id="api-access" title="API access" description="Used by ACARS clients and API integrations. Do not share it.">
        <div class="px-5 py-4">
            <x-ts-alert color="primary" light shadowless role="status">
                <strong>Legacy API key.</strong>
                Personal access tokens (above) are preferred for new integrations.
            </x-ts-alert>
        </div>

        <div class="grid items-center gap-x-6 gap-y-1.5 px-5 py-3.5 sm:grid-cols-[minmax(0,1fr)_auto]" x-data="{ revealed: false }">
            <div class="grid gap-0.5">
                <x-ts-label label="API key" />
                <x-ts-hint hint="Your personal key. Keep it secret." />
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($this->apiKey)
                    <code class="break-all rounded-md bg-gray-50 px-3 py-1.5 font-mono text-[13px] dark:bg-dark-900/40" x-show="revealed" x-cloak>{{ $this->apiKey }}</code>
                @endif
                <code class="rounded-md bg-gray-50 px-3 py-1.5 font-mono text-[13px] dark:bg-dark-900/40" @if ($this->apiKey) x-show="! revealed" @endif>••••••••••••••••••••</code>

                <x-ts-button sm light type="button" :disabled="! $this->apiKey" x-on:click="revealed = ! revealed">
                    <span x-text="revealed ? 'Hide' : 'Show'">Show</span>
                </x-ts-button>
            </div>
        </div>

        <x-slot:footer>
            <x-ts-button sm outline color="amber" type="button" data-prompt="Are you sure? This will reset your API key." data-confirm="Regenerate" data-keep="Keep" x-on:click="$tsui.interaction('dialog').wireable($wire.$id).question($escapeHtml($el.dataset.prompt)).confirm($el.dataset.confirm, 'regenerate').cancel($el.dataset.keep).send()">Regenerate API key</x-ts-button>
        </x-slot:footer>
    </x-vms::form.section>
</div>
