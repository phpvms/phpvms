<?php

declare(strict_types=1);

use App\Features\ActivityFeed\ActivityFeedServiceProvider;
use App\Features\AdminTabs\AdminTabsServiceProvider;
use App\Features\AircraftHolds\AircraftHoldsServiceProvider;
use App\Features\Bids\BidsServiceProvider;
use App\Features\Comments\CommentsServiceProvider;
use App\Features\Dashboard\DashboardServiceProvider;
use App\Features\Email\EmailServiceProvider;
use App\Features\Flights\FlightsServiceProvider;
use App\Features\Hooks\HooksServiceProvider;
use App\Features\Inbox\InboxServiceProvider;
use App\Features\Ofp\OfpServiceProvider;
use App\Features\PilotLeave\PilotLeaveServiceProvider;
use App\Features\Pireps\PirepsServiceProvider;
use App\Features\Profile\ProfileServiceProvider;
use App\Features\Reactions\ReactionsServiceProvider;
use App\Features\Shell\ShellServiceProvider;
use App\Features\Themes\ThemeFieldsServiceProvider;
use App\Features\Tiles\TilesServiceProvider;
use App\Features\Tour\TourServiceProvider;
use App\Providers\AddonServiceProvider;
use App\Providers\AppServiceProvider;
use App\Providers\ExtensionsServiceProvider;
use App\Providers\Filament\AdminPanelProvider;
use App\Providers\Filament\SystemPanelProvider;
use App\Providers\FirstPartyMetricsServiceProvider;
use App\Providers\FortifyServiceProvider;
use App\Providers\MetricsServiceProvider;
use App\Providers\PassportServiceProvider;
use SocialiteProviders\Manager\ServiceProvider;

return [
    /*
     * Application Service Providers...
     */
    AppServiceProvider::class,

    // Register the extension hub BEFORE the addon engine so the
    // `extensions` binding exists when addon providers boot and register widgets.
    ExtensionsServiceProvider::class,

    // Same reasoning as ExtensionsServiceProvider: the `metrics` binding must
    // exist before any addon ServiceProvider::boot() calls the Metrics
    // facade. FirstPartyMetricsServiceProvider registers core's own metrics
    // from boot() the same way an addon would, so it is listed after the hub
    // and (like the addon engine) after the binding is registered.
    MetricsServiceProvider::class,
    FirstPartyMetricsServiceProvider::class,

    // Same reasoning again: the tile registry must be bound before addon
    // providers register tiles, so every provider sees the one singleton.
    TilesServiceProvider::class,
    // The hook dispatcher must be bound before addon providers boot and
    // register their hook listeners.
    HooksServiceProvider::class,

    AddonServiceProvider::class,
    PassportServiceProvider::class,
    FortifyServiceProvider::class,

    // Hooks the tour slice to the PIREP lifecycle; event discovery does not
    // reach app/Features, and the deletion hook is a model event.
    TourServiceProvider::class,
    AircraftHoldsServiceProvider::class,

    // Writes the activity feed from events across the app.
    ActivityFeedServiceProvider::class,

    // Feature slices: each registers its Livewire component namespace.
    AdminTabsServiceProvider::class,
    FlightsServiceProvider::class,
    BidsServiceProvider::class,
    ProfileServiceProvider::class,
    DashboardServiceProvider::class,
    EmailServiceProvider::class,
    PilotLeaveServiceProvider::class,
    PirepsServiceProvider::class,
    OfpServiceProvider::class,
    ShellServiceProvider::class,
    CommentsServiceProvider::class,
    InboxServiceProvider::class,
    ReactionsServiceProvider::class,
    ThemeFieldsServiceProvider::class,

    AdminPanelProvider::class,
    SystemPanelProvider::class,

    /**
     * Package Service Providers
     */
    ServiceProvider::class,
];
