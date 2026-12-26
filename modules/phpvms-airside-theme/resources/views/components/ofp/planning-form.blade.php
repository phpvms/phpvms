@props(['planning'])

{{--
  The SimBrief planning form: the Flight information, Planning options and Briefing options fieldsets, with every
  provider field name. Used by the planning page and by the planning drawer on the flight page; the simbrief-attempt
  island (resources/js/islands/simbrief-attempt.ts) reads it through [data-role="options"].
  Props: planning (a SimBriefPlanningData).
--}}
@php
    $fields = $planning->providerFields;
    $enabledOptions = ['0' => __('common.disabled'), '1' => __('common.enabled')];
    $contingencyOptions = [
        '0' => __('simbrief.options.none'), 'auto' => 'AUTO', 'easa' => 'EASA',
        '0.03/5' => __('simbrief.options.percent_or_minutes', ['percent' => 3, 'minutes' => '05']), '0.03/10' => __('simbrief.options.percent_or_minutes', ['percent' => 3, 'minutes' => '10']), '0.03/15' => __('simbrief.options.percent_or_minutes', ['percent' => 3, 'minutes' => '15']),
        '0.05/5' => __('simbrief.options.percent_or_minutes', ['percent' => 5, 'minutes' => '05']), '0.05/10' => __('simbrief.options.percent_or_minutes', ['percent' => 5, 'minutes' => '10']), '0.05/15' => __('simbrief.options.percent_or_minutes', ['percent' => 5, 'minutes' => '15']),
        '0.03' => '3%', '0.05' => '5%', '0.1' => '10%', '0.15' => '15%',
        '3' => __('simbrief.options.minutes', ['minutes' => '03']), '5' => __('simbrief.options.minutes', ['minutes' => '05']), '10' => __('simbrief.options.minutes', ['minutes' => '10']), '15' => __('simbrief.options.minutes', ['minutes' => '15']),
    ];
    $reserveOptions = collect(['auto', '0', '15', '30', '45', '60', '75', '90'])
        ->mapWithKeys(fn (string $value): array => [$value => $value === 'auto' ? 'AUTO' : __('simbrief.options.minutes', ['minutes' => $value])])
        ->all();
    $layoutOptions = [
        'lido' => 'LIDO', 'aal' => 'American Airlines', 'aca' => 'Air Canada', 'afr' => 'Air France (2012)',
        'afr2017' => 'Air France (2017)', 'awe' => 'US Airways', 'baw' => 'British Airways', 'ber' => 'Air Berlin',
        'dal' => 'Delta Air Lines', 'dlh' => 'Lufthansa', 'ein' => 'Aer Lingus', 'etd' => 'Etihad Airways',
        'ezy' => 'easyJet', 'gwi' => 'Germanwings', 'jbu' => 'JetBlue Airways', 'jza' => 'Jazz Aviation',
        'klm' => 'KLM Royal Dutch Airlines', 'qfa' => 'Qantas', 'ryr' => 'Ryanair', 'swa' => 'Southwest Airlines',
        'thy' => 'Turkish Airlines', 'uae' => 'Emirates Airline', 'ual' => 'United Airlines (2012)',
        'ual f:wz' => 'United Airlines (2018)',
    ];
    $callsignOptions = collect($planning->callsignOptions)->mapWithKeys(fn (string $value): array => [$value => $value])->all();
    $pilot = auth()->user();
@endphp
<form {{ $attributes->class('grid min-w-0') }} data-role="options" autocomplete="off" onsubmit="return false">
    <fieldset class="vms-ofp-planning-fieldset m-0 grid min-w-0 gap-4 border-0 border-t border-gray-200 p-0 py-6 first:border-t-0 first:pt-0 last:pb-0 md:grid-cols-[14rem_minmax(0,1fr)] md:gap-8 dark:border-dark-700" aria-labelledby="ofp-group-flight">
        <div class="vms-ofp-planning-fieldset-intro min-w-0">
            <p id="ofp-group-flight" class="m-0 mb-1 text-[15px] font-extrabold">{{ __('airside.ofp.flight_information') }}</p>
            <p class="m-0 clear-both text-[13px] text-gray-500 dark:text-dark-400">{{ __('airside.ofp.flight_information_description') }}</p>
        </div>
        <div class="vms-ofp-planning-fieldset-fields grid min-w-0 content-start gap-4 sm:grid-cols-2">
        @if ($pilot)
            <p class="m-0 text-[13px] sm:col-span-2">
                <span class="font-semibold">{{ $pilot->name }}</span>
                <span class="font-mono">{{ $pilot->ident }}</span>
            </p>
        @endif

        @if ($planning->callsignEditable)
            <x-vms::ofp.select name="callsign" :label="__('airside.ofp.atc_callsign')" :options="$callsignOptions" :value="$fields['callsign'] ?? null" />
        @else
            <x-vms::ofp.input name="callsign" :label="__('airside.ofp.atc_callsign')" :value="$fields['callsign'] ?? ''" readonly />
        @endif
        <x-vms::ofp.input name="orig" :label="__('airside.ofp.departure_airport')" :value="$fields['orig'] ?? ''" readonly />
        <x-vms::ofp.input name="dest" :label="__('airside.ofp.arrival_airport')" :value="$fields['dest'] ?? ''" readonly />
        <x-vms::ofp.input name="altn" :label="__('airside.ofp.alternate_airport')" :value="$fields['altn'] ?? 'AUTO'" maxlength="8" />
        <x-vms::ofp.input name="std" :label="__('airside.ofp.scheduled_departure_time')" :value="$planning->flight->scheduledDeparture ?? ''" readonly />
        <x-vms::ofp.input name="etd" :label="__('airside.ofp.estimated_departure_time')" value="" readonly data-role="etd" />
        <x-vms::ofp.input name="date" :label="__('airside.ofp.date_of_flight')" value="" readonly data-role="date" />

        <div class="sm:col-span-2">
            <x-ts-textarea :label="__('airside.ofp.preferred_route')" id="ofp-route" name="route" rows="3" class="font-mono text-[12.5px]" :value="$fields['route'] ?? ''" />
        </div>
        </div>
    </fieldset>

    <fieldset class="vms-ofp-planning-fieldset m-0 grid min-w-0 gap-4 border-0 border-t border-gray-200 p-0 py-6 first:border-t-0 first:pt-0 last:pb-0 md:grid-cols-[14rem_minmax(0,1fr)] md:gap-8 dark:border-dark-700" aria-labelledby="ofp-group-planning" x-data="{ stepclimbs: @js((string) ($fields['stepclimbs'] ?? '0')) }">
        <div class="vms-ofp-planning-fieldset-intro min-w-0">
            <p id="ofp-group-planning" class="m-0 mb-1 text-[15px] font-extrabold">{{ __('airside.ofp.planning_options') }}</p>
            <p class="m-0 clear-both text-[13px] text-gray-500 dark:text-dark-400">{{ __('airside.ofp.planning_options_description') }}</p>
        </div>
        <div class="vms-ofp-planning-fieldset-fields grid min-w-0 content-start gap-4 sm:grid-cols-2">
        <x-ts-input :label="__('airside.ofp.preferred_level')" id="ofp-fl" name="fl" maxlength="5" :value="$fields['fl'] ?? ''" x-bind:disabled="stepclimbs === '1'" />
        <x-vms::ofp.select name="contpct" :label="__('airside.ofp.contingency_fuel')" :options="$contingencyOptions" :value="$fields['contpct'] ?? '0.05/5'" />
        <x-vms::ofp.select name="resvrule" :label="__('airside.ofp.reserve_fuel')" :options="$reserveOptions" :value="$fields['resvrule'] ?? '30'" />
        <x-vms::ofp.select name="find_sidstar" :label="__('airside.ofp.sidstar_type')" :options="['C' => __('simbrief.options.conventional'), 'R' => 'RNAV']" :value="$fields['find_sidstar'] ?? 'R'" />
        <x-vms::ofp.select name="stepclimbs" :label="__('airside.ofp.plan_stepclimbs')" :options="$enabledOptions" :value="$fields['stepclimbs'] ?? '0'" x-model="stepclimbs" />
        <x-vms::ofp.select name="etops" :label="__('airside.ofp.etops_planning')" :options="$enabledOptions" :value="$fields['etops'] ?? '0'" />
        </div>
    </fieldset>

    <fieldset class="vms-ofp-planning-fieldset m-0 grid min-w-0 gap-4 border-0 border-t border-gray-200 p-0 py-6 first:border-t-0 first:pt-0 last:pb-0 md:grid-cols-[14rem_minmax(0,1fr)] md:gap-8 dark:border-dark-700" aria-labelledby="ofp-group-briefing">
        <div class="vms-ofp-planning-fieldset-intro min-w-0">
            <p id="ofp-group-briefing" class="m-0 mb-1 text-[15px] font-extrabold">{{ __('airside.ofp.briefing_options') }}</p>
            <p class="m-0 clear-both text-[13px] text-gray-500 dark:text-dark-400">{{ __('airside.ofp.briefing_options_description') }}</p>
        </div>
        <div class="vms-ofp-planning-fieldset-fields grid min-w-0 content-start gap-4 sm:grid-cols-2">
        <x-vms::ofp.select name="planformat" :label="__('airside.ofp.layout')" :options="$layoutOptions" :value="$fields['planformat'] ?? 'lido'" />
        <x-vms::ofp.select name="units" :label="__('airside.ofp.units')" :options="['KGS' => 'KGS', 'LBS' => 'LBS']" :value="$fields['units'] ?? 'LBS'" />
        <x-vms::ofp.select name="navlog" :label="__('airside.ofp.navlog')" :options="$enabledOptions" :value="$fields['navlog'] ?? '1'" />
        <x-vms::ofp.select name="tlr" :label="__('airside.ofp.runway_analysis')" :options="$enabledOptions" :value="$fields['tlr'] ?? '1'" />
        <x-vms::ofp.select name="notams" :label="__('airside.ofp.include_notams')" :options="$enabledOptions" :value="$fields['notams'] ?? '1'" />
        <x-vms::ofp.select name="firnot" :label="__('airside.ofp.fir_notams')" :options="$enabledOptions" :value="$fields['firnot'] ?? '0'" />
        <x-vms::ofp.select name="maps" :label="__('airside.ofp.flight_maps')" :options="['detail' => __('simbrief.options.detailed'), 'simple' => __('simbrief.options.simple'), 'none' => __('simbrief.options.none')]" :value="$fields['maps'] ?? 'detail'" />
        </div>
    </fieldset>
</form>
