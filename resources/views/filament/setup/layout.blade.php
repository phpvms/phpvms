{{--
  airside's account page (nav, hero, one card that starts in it, footer) around a
  Filament setup page. Nav links are left out: nothing else answers until setup is done.
--}}
@php
    $branding = app(\App\Support\Branding::class);
    $title = $livewire->getTitle();
    $intro = $livewire->getIntro();
    $icon = $livewire->getCardIcon();
    $wide = $icon === null;
@endphp

<x-filament-panels::layout.base :livewire="$livewire">
    @push('styles')
        @vite('modules/phpvms-airside-theme/resources/css/setup.css')
    @endpush

    <div class="vms-landing vms-setup antialiased">
        <header class="vms-landing-nav grid items-center gap-4 px-5 py-5 md:px-11 md:py-6">
            <div class="vms-landing-brand flex items-center gap-3">
                <img src="{{ $branding->logo(52) }}" alt="" aria-hidden="true">
                <span>{{ $branding->name() }}</span>
            </div>
        </header>

        <main class="grow">
            <section @class(['vms-landing-hero min-h-0 items-start', 'min-h-80 md:min-h-95' => $wide, 'h-60 md:h-64' => ! $wide])>
                {{-- By path: the theme's `vms` components are only registered once its addon boots. --}}
                {!! view()->file(base_path('modules/phpvms-airside-theme/resources/views/components/landing-hero-art.blade.php'), ['attributes' => new \Illuminate\View\ComponentAttributeBag()])->render() !!}
                @if ($wide)
                    <div class="vms-landing-hero-body mx-auto w-full max-w-3xl px-8 pt-8 pb-44 md:px-13 md:pt-12 md:pb-48">
                        <h1 class="vms-landing-title mt-0 text-5xl md:text-6xl">{{ $title }}</h1>
                        <p class="vms-landing-lead mt-3 text-base md:text-lg">{{ $intro }}</p>
                    </div>
                @endif
            </section>

            <div @class(['relative mx-auto w-full px-8 md:px-5', '-mt-40 md:-mt-45 '.$livewire->getCardWidth() => $wide, '-mt-36 max-w-md md:-mt-40' => ! $wide])>
                <div class="vms-setup-card">
                    @unless ($wide)
                        <header class="flex items-center gap-3 px-5 pt-6 sm:px-8 sm:pt-7">
                            <span class="grid size-10 shrink-0 place-items-center rounded-lg bg-(--vms-brand-soft) text-(--vms-brand)">
                                <x-filament::icon :icon="$icon" class="size-5" />
                            </span>
                            <div class="grid">
                                <h1 class="text-base font-semibold">{{ $title }}</h1>
                                <p class="text-[13px] text-gray-500 dark:text-gray-400">{{ $intro }}</p>
                            </div>
                        </header>
                    @endunless

                    <div class="px-5 py-6 sm:px-8 sm:py-7">
                        {{ $slot }}
                    </div>

                    @auth
                        <div class="vms-setup-card-footer text-center">
                            {{-- GET /logout lands on the public site, which is down during setup --}}
                            <form method="post" action="{{ filament()->getLogoutUrl() }}">
                                @csrf
                                <button type="submit" class="text-sm font-medium text-primary-600 dark:text-primary-400">{{ __('ui.sign_out') }}</button>
                            </form>
                        </div>
                    @endauth
                </div>
            </div>
        </main>

        <footer class="vms-landing-footer flex flex-wrap items-center justify-between gap-4 px-6 py-6">
            <span>{{ $branding->name() }}</span>
            <span>&copy; {{ date('Y') }} &middot; {{ __('airside.common.powered_by') }} <a href="https://www.phpvms.net" target="_blank" rel="noopener">phpvms</a></span>
        </footer>
    </div>
</x-filament-panels::layout.base>
