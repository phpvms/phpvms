@props(['flight', 'fixes' => []])

{{-- The route map card of a flight briefing. The page loads the route-map island script. --}}
<section class="vms-briefing-map rounded-(--vms-radius-lg) border border-gray-200 bg-white p-3.5 dark:border-dark-700 dark:bg-dark-800" aria-label="{{ __('flights.route') }}">
    <x-vms::flights.route-map :flight="$flight" :fixes="$fixes" :overlay="false" />
</section>
