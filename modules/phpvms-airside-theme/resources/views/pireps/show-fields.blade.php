{{-- PIREP fields tab: the custom fields the pilot or the ACARS client filed. Variable: $pirep (PirepData). --}}
<div class="pt-4">
    @if (count($pirep->fields) > 0)
        <x-ts-card scope="airside.widget" role="region" aria-labelledby="pirep-fields-title" class="p-0!">
            <div class="flex items-center justify-between gap-3 border-b border-gray-200 px-5 py-3.5 dark:border-dark-700">
                <h2 id="pirep-fields-title" class="m-0 text-base font-extrabold tracking-tight">{{ __('airside.pireps.fields') }}</h2>
                <span class="text-xs text-dark-500 tabular-nums dark:text-dark-400">{{ count($pirep->fields) }}</span>
            </div>
            <dl class="vms-pirep-fields m-0 grid sm:grid-cols-2">
                @foreach ($pirep->fields as $field)
                    <div class="grid grid-cols-[minmax(0,1fr)_auto] items-baseline gap-4 border-b border-gray-100 px-5 py-2.5 dark:border-dark-700/60">
                        <dt class="truncate text-[13px] text-dark-500 dark:text-dark-400" title="{{ $field->name }}">{{ $field->name }}</dt>
                        <dd class="m-0 max-w-[16rem] truncate text-right font-mono text-xs font-medium" title="{{ $field->value }}">{{ filled($field->value) ? $field->value : '—' }}</dd>
                    </div>
                @endforeach
            </dl>
        </x-ts-card>
    @else
        <x-vms::ui.empty icon="list" :title="__('airside.pireps.no_fields_title')" :description="__('airside.pireps.no_fields_description')" />
    @endif
</div>
