{{-- The briefing page's actions. State comes from App\Features\Ofp\Livewire\BriefingActions. --}}
@php
    $briefing = $this->briefing;
    $prefileLinks = array_filter($briefing->prefileLinks);
@endphp
<x-ts-card header="Actions" class="min-w-0" aria-label="Actions">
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
                <x-ts-button type="button" class="w-full" x-on:click="editorLoading = true; $tsui.open.modal('ofp-editor')">Edit OFP</x-ts-button>
            @endif

            @if ($briefing->canRegenerate)
                <x-ts-button type="button" color="slate" light class="w-full" wire:click="regenerate" wire:loading.attr="disabled" wire:target="regenerate">Regenerate OFP</x-ts-button>
            @endif

            @if ($briefing->canCancel)
                <x-ts-button
                    type="button"
                    color="red"
                    light
                    class="w-full"
                    data-prompt="Cancel this unused briefing? This cannot be undone."
                    data-confirm="Confirm cancellation"
                    data-keep="Keep briefing"
                    x-on:click="$tsui.interaction('dialog').wireable($wire.$id).question($escapeHtml($el.dataset.prompt)).confirm($el.dataset.confirm, 'cancel').cancel($el.dataset.keep).send()"
                >Cancel unused briefing</x-ts-button>
            @endif

            @if (count($briefing->downloads))
                <x-vms::ui.drawer name="ofp-downloads" title="Downloads" description="Files generated with this SimBrief briefing.">
                    <x-slot:trigger>
                        <x-ts-button type="button" color="slate" light class="w-full">
                            <x-vms::ui.icon name="arrow-down-tray" />
                            Downloads
                        </x-ts-button>
                    </x-slot:trigger>

                    <section class="grid gap-2" aria-label="Downloads">
                        <p>Briefing downloads</p>
                        @foreach ($briefing->downloads as $download)
                            <a class="text-sm hover:underline" href="{{ $download['url'] }}" target="_blank" rel="noopener">{{ $download['name'] }}</a>
                        @endforeach
                    </section>
                </x-vms::ui.drawer>
            @endif

            @if ($briefing->editorUrl)
                {{-- x-ts-modal teleports itself; editorOpen follows it so closing unloads the iframe. --}}
                <x-ts-modal id="ofp-editor" size="5xl" paddingless
                    :title="'Edit OFP · '.$briefing->flight->summary->callsign.' · '.($briefing->flight->summary->dpt ?? '—').' → '.($briefing->flight->summary->arr ?? '—')"
                    x-on:open="editorOpen = true"
                    x-on:close="editorOpen = false">
                    <p class="px-5 pt-1 pb-3 text-[13px]">Changes are made securely in SimBrief and remain subject to its own session and controls.</p>
                    <div class="relative h-[min(760px,78dvh)]">
                        <div x-show="editorLoading" class="absolute inset-0 z-10 grid place-items-center" role="status" aria-live="polite">
                            <div class="grid justify-items-center gap-1 text-center">
                                <div class="inline-flex min-w-0 items-center"><x-ts-spinner sm /></div>
                                <strong>Opening SimBrief editor</strong>
                                <p class="text-[13px]">The editor is loading in a protected embedded window.</p>
                            </div>
                        </div>
                        <template x-if="editorOpen">
                            <iframe class="size-full border-0" src="{{ $briefing->editorUrl }}" title="SimBrief OFP editor" x-on:load="editorLoading = false"></iframe>
                        </template>
                    </div>

                    <x-slot:footer unwrapped class="flex flex-wrap items-center justify-between gap-3">
                        <p class="max-w-md text-xs">The embedded editor is operated by SimBrief. phpVMS cannot inspect or control its cross-origin content.</p>
                        <div class="flex flex-wrap gap-2">
                            <x-ts-button type="button" color="slate" light x-on:click="$tsui.close.modal('ofp-editor')">Close</x-ts-button>
                            <x-ts-button type="button" x-on:click="$wire.syncEdited().then((ready) => { if (ready) $tsui.close.modal('ofp-editor') })" wire:loading.attr="disabled" wire:target="syncEdited">Return to briefing / Download updated OFP</x-ts-button>
                        </div>
                    </x-slot:footer>
                </x-ts-modal>
            @endif
        </div>

        @if (count($prefileLinks))
            <p>Network prefile</p>
            @foreach ($prefileLinks as $name => $url)
                <a class="text-sm hover:underline" href="{{ $url }}" target="_blank" rel="noopener">{{ $name }}</a>
            @endforeach
        @endif
    </div>
</x-ts-card>
