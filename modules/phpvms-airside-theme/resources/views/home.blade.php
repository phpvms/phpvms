<x-vms::layouts.landing :title="__('home.welcome.title')">
    <section class="vms-landing-hero" aria-labelledby="hero-title">
        <x-vms::landing-hero-art />
        <div class="vms-landing-hero-body">
            <p class="vms-landing-eyebrow">{{ __('airside.home.eyebrow') }}</p>
            <h1 id="hero-title" class="vms-landing-title">{{ __('airside.home.hero_line_1') }}<br><span>{{ __('airside.home.hero_line_2') }}</span></h1>
            <p class="vms-landing-lead">{{ __('airside.home.intro') }}</p>
            <div class="vms-landing-actions">
                <a href="{{ url('/register') }}" class="vms-pill vms-pill--dark vms-pill--lg">{{ __('airside.home.join') }}</a>
                <a href="{{ url('/flights') }}" class="vms-pill vms-pill--light vms-pill--lg">{{ __('airside.home.explore_routes') }}</a>
            </div>
        </div>
    </section>

    <section class="vms-landing-stories" aria-label="{{ __('airside.home.why_fly_with_us') }}">
        <article class="vms-story">
            <p class="vms-story-label">{{ __('airside.home.dispatch_eyebrow') }}</p>
            <h3>{{ __('airside.home.dispatch_title') }}</h3>
            <p>{{ __('airside.home.dispatch_text') }}</p>
        </article>
        <article class="vms-story">
            <p class="vms-story-label">{{ __('airside.home.tracking_eyebrow') }}</p>
            <h3>{{ __('airside.home.tracking_title') }}</h3>
            <p>{{ __('airside.home.tracking_text') }}</p>
        </article>
        <article class="vms-story">
            <p class="vms-story-label">{{ __('airside.home.community_eyebrow') }}</p>
            <h3>{{ __('airside.home.community_title') }}</h3>
            <p>{{ __('airside.home.community_text') }}</p>
        </article>
    </section>

    @include('page-sections.news', [
        'heading' => __('airside.home.announcements'),
        'news' => \App\Features\Dashboard\Livewire\LatestNews::items(3),
    ])
</x-vms::layouts.landing>
