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

    <section class="vms-landing-news" aria-labelledby="news-title">
        <div class="vms-section-head">
            <div>
                <p class="vms-section-eyebrow">{{ __('airside.home.announcements') }}</p>
                <h2 id="news-title" class="vms-section-title">{{ __('ui.latest_news') }}</h2>
            </div>
        </div>
        <div class="vms-news-grid">
            <article class="vms-news">
                <time datetime="2026-10-28">28 October 2026</time>
                <h4>Summer schedule is live</h4>
                <p>Forty new routes across Europe and the Atlantic, plus two new A350 bases.</p>
            </article>
            <article class="vms-news">
                <time datetime="2026-10-14">14 October 2026</time>
                <h4>Around the Pacific tour</h4>
                <p>A twelve-leg journey from Honolulu to Sydney. Bid the whole tour in one go.</p>
            </article>
            <article class="vms-news">
                <time datetime="2026-10-02">2 October 2026</time>
                <h4>Welcome to our new pilots</h4>
                <p>Thirty-two pilots joined the crew last month. Say hello on Discord.</p>
            </article>
        </div>
    </section>
</x-vms::layouts.landing>
