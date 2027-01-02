{{-- The briefing page's actions. State comes from App\Features\Ofp\Livewire\BriefingActions. --}}
@php
    $briefing = $this->briefing;
    $prefileLinks = array_filter($briefing->prefileLinks);
@endphp
<x-ts-card scope="airside.widget" :header="__('airside.ofp.actions')" class="min-w-0" :aria-label="__('airside.ofp.actions')">
    <div class="grid content-start gap-3">
        @if ($failure)
            <x-ts-alert color="red" light shadowless role="alert">{{ $failure }}</x-ts-alert>
        @endif

        <x-render-hook :fills="$this->actionFills" />
        @if (\App\View\Components\RenderHook::renderable($this->actionFills) !== [])
            <hr />
        @endif

        <div class="grid gap-2" x-data="{ editorOpen: false, editorLoading: true }">
            @if ($briefing->editorUrl)
                <x-ts-button type="button" class="w-full" x-on:click="editorLoading = true; $tsui.open.modal('ofp-editor')">{{ __('airside.ofp.edit') }}</x-ts-button>
            @endif

            @if ($briefing->canRegenerate)
                <x-ts-button type="button" color="slate" light class="w-full" wire:click="regenerate" wire:loading.attr="disabled" wire:target="regenerate">{{ __('airside.ofp.regenerate') }}</x-ts-button>
            @endif

            @if ($briefing->canCancel)
                <x-ts-button
                    type="button"
                    color="red"
                    light
                    class="w-full"
                    :data-prompt="__('airside.ofp.cancel_prompt')"
                    :data-confirm="__('airside.ofp.cancel_confirm')"
                    :data-keep="__('airside.ofp.keep_briefing')"
                    x-on:click="$tsui.interaction('dialog').wireable($wire.$id).question($escapeHtml($el.dataset.prompt)).confirm($el.dataset.confirm, 'cancel').cancel($el.dataset.keep).send()"
                >{{ __('airside.ofp.cancel_unused') }}</x-ts-button>
            @endif

            @if (count($briefing->downloads))
                <x-vms::ui.drawer name="ofp-downloads" :title="trans_choice('common.download', 2)" :description="__('airside.ofp.downloads_description')">
                    <x-slot:trigger>
                        <x-ts-button type="button" color="slate" light class="w-full">
                            <x-vms::ui.icon name="arrow-down-tray" />
                            {{ trans_choice('common.download', 2) }}
                        </x-ts-button>
                    </x-slot:trigger>

                    <section class="grid gap-2" aria-label="{{ trans_choice('common.download', 2) }}">
                        <p>{{ __('airside.ofp.briefing_downloads') }}</p>
                        @foreach ($briefing->downloads as $download)
                            <a class="text-sm hover:underline" href="{{ $download['url'] }}" target="_blank" rel="noopener">{{ $download['name'] }}</a>
                        @endforeach
                    </section>
                </x-vms::ui.drawer>
            @endif

            @if ($briefing->editorUrl)
                {{-- x-ts-modal teleports itself; editorOpen follows it so closing unloads the iframe. --}}
                <x-ts-modal id="ofp-editor" size="5xl" paddingless
                    :title="__('airside.ofp.edit').' · '.$briefing->flight->summary->callsign.' · '.($briefing->flight->summary->dpt ?? '—').' → '.($briefing->flight->summary->arr ?? '—')"
                    x-on:open="editorOpen = true"
                    x-on:close="editorOpen = false">
                    <p class="px-5 pt-1 pb-3 text-[13px]">{{ __('airside.ofp.editor_notice') }}</p>
                    <div class="relative h-[min(760px,78dvh)]">
                        <div x-show="editorLoading" class="absolute inset-0 z-10 grid place-items-center" role="status" aria-live="polite">
                            <div class="grid justify-items-center gap-1 text-center">
                                <div class="inline-flex min-w-0 items-center"><x-ts-spinner sm /></div>
                                <strong>{{ __('airside.ofp.editor_opening') }}</strong>
                                <p class="text-[13px]">{{ __('airside.ofp.editor_loading') }}</p>
                            </div>
                        </div>
                        <template x-if="editorOpen">
                            <iframe class="size-full border-0" src="{{ $briefing->editorUrl }}" title="{{ __('airside.ofp.editor_title') }}" x-on:load="editorLoading = false"></iframe>
                        </template>
                    </div>

                    <x-slot:footer unwrapped class="flex flex-wrap items-center justify-between gap-3">
                        <p class="max-w-md text-xs">{{ __('airside.ofp.editor_disclaimer') }}</p>
                        <div class="flex flex-wrap gap-2">
                            <x-ts-button type="button" color="slate" light x-on:click="$tsui.close.modal('ofp-editor')">{{ __('common.close') }}</x-ts-button>
                            <x-ts-button type="button" x-on:click="$wire.syncEdited().then((ready) => { if (ready) $tsui.close.modal('ofp-editor') })" wire:loading.attr="disabled" wire:target="syncEdited">{{ __('airside.ofp.return_to_briefing') }}</x-ts-button>
                        </div>
                    </x-slot:footer>
                </x-ts-modal>
            @endif
        </div>

        @if (count($prefileLinks))
            <h3 class="m-0 mt-2 text-[13px] font-bold">{{ __('airside.ofp.network_prefile') }}</h3>
            <div class="grid grid-cols-2 gap-2">
                @foreach ($prefileLinks as $name => $url)
                    <x-ts-button :href="$url" target="_blank" rel="noopener" color="slate" light class="w-full">{{ ['ivao' => 'IVAO', 'pilotEdge' => 'PilotEdge', 'poscon' => 'POSCON', 'vatsim' => 'VATSIM'][$name] ?? $name }}</x-ts-button>
                @endforeach
            </div>
        @endif
    </div>
</x-ts-card>
