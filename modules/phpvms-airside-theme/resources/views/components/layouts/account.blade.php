@props(['title', 'heading' => null, 'intro' => null])

{{--
  The account pages: the landing nav and footer, the home hero cut low, and one card that starts in it.
  Props: title (page title), heading and intro (hero text; setting heading also makes the card wide).
  Attributes go on the card wrapper. Slots: default (card body), footer, scripts.
--}}
<x-vms::layouts.landing :title="$title">
    <section @class(['vms-landing-hero min-h-0 items-start', 'h-80 md:h-95' => $heading, 'h-60 md:h-64' => ! $heading]) @if ($heading) aria-labelledby="hero-title" @endif>
        <x-vms::landing-hero-art />
        @if ($heading)
            <div class="vms-landing-hero-body mx-auto w-full max-w-3xl px-8 pt-8 pb-0 md:px-13 md:pt-12">
                <h1 id="hero-title" class="vms-landing-title mt-0 text-5xl md:text-6xl">{{ $heading }}</h1>
                <p class="vms-landing-lead mt-3 text-base md:text-lg">{{ $intro }}</p>
            </div>
        @endif
    </section>

    <div {{ $attributes->class(['vms-auth-card relative mx-auto w-full px-8 md:px-5', '-mt-40 max-w-3xl md:-mt-45' => $heading, '-mt-36 max-w-md md:-mt-40' => ! $heading]) }}>
        <x-ts-card scope="airside.auth" round="xl" bordered paddingless>
            {{ $slot }}

            {{-- A signed-in pilot can land here (verify, confirm, authorize) and must be able to leave. --}}
            @if (isset($footer) || auth()->check())
                <x-slot:footer>
                    <div class="flex w-full flex-wrap items-center justify-center gap-x-6 gap-y-2 [&>a]:text-sm [&>a]:font-medium [&>a]:text-primary-600 dark:[&>a]:text-primary-400">
                        {{ $footer ?? '' }}
                        @auth
                            <a href="{{ url('/logout') }}">{{ __('ui.sign_out') }}</a>
                        @endauth
                    </div>
                </x-slot:footer>
            @endif
        </x-ts-card>
    </div>

    @isset($scripts)
        <x-slot:scripts>{{ $scripts }}</x-slot:scripts>
    @endisset
</x-vms::layouts.landing>
