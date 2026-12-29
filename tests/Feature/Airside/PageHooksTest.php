<?php

declare(strict_types=1);

require_once __DIR__.'/Flights/Support.php';

use App\Features\Dashboard\DashboardWidget;
use App\Features\Dashboard\Livewire\DashboardBoard;
use App\Features\Flights\Livewire\FlightManifest;
use App\Features\Hooks\Facades\Hooks;
use App\Features\Hooks\Fill;
use App\Features\Profile\ProfileTab;
use App\Features\Tour\Livewire\TourList;
use App\Hooks\Filters\FilterDashboardWidgets;
use App\Hooks\Filters\FilterProfileTabs;
use App\Hooks\Slots\SlotAuthForm;
use App\Hooks\Slots\SlotFlightCards;
use App\Hooks\Slots\SlotFlightRowBadges;
use App\Hooks\Slots\SlotMenuItems;
use App\Hooks\Slots\SlotPage;
use App\Hooks\Slots\SlotPirepCards;
use App\Hooks\Slots\SlotPirepRow;
use App\Hooks\Slots\SlotTour;
use App\Models\News;
use App\Models\Pirep;
use Livewire\Livewire;

/**
 * The hook points addons use on the airside pages.
 */
final class PageHooksProbe
{
    public function handle(SlotPage $hook): void
    {
        $record = $hook->record instanceof News ? $hook->record->subject : '-';
        $hook->add(Fill::html(sprintf('<b>probe:%s:%s:%s</b>', $hook->placement, $hook->page, $record)));
    }
}

final class PageHooksAccountProbe
{
    public function handle(SlotMenuItems $hook): void
    {
        if ($hook->placement === SlotMenuItems::ACCOUNT) {
            $hook->add(Fill::html('<b>probe:account</b>'));
        }
    }
}

final class PageHooksAuthProbe
{
    public function handle(SlotAuthForm $hook): void
    {
        $hook->add(Fill::html('<b>probe:auth:'.$hook->placement.'</b>'));
    }
}

final class PageHooksFlightCardProbe
{
    public function handle(SlotFlightCards $hook): void
    {
        $hook->add(Fill::html('<b>probe:'.$hook->placement.':'.$hook->flight->summary->id.'</b>'));
    }
}

final class PageHooksRowBadgeProbe
{
    public function handle(SlotFlightRowBadges $hook): void
    {
        $hook->add(Fill::html('<b>probe:badge:'.$hook->flight->id.'</b>'));
    }
}

final class PageHooksPirepProbe
{
    public function handle(SlotPirepRow|SlotPirepCards $hook): void
    {
        $hook->add(Fill::html('<b>probe:'.$hook->placement.':'.$hook->pirep->id.'</b>'));
    }
}

final class PageHooksTourProbe
{
    public function handle(SlotTour $hook): void
    {
        $hook->add(Fill::html('<b>probe:'.$hook->placement.':'.$hook->tour->id.'</b>'));
    }
}

final class PageHooksTabProbe
{
    public function handle(FilterProfileTabs $hook): array
    {
        return [...$hook->value, new ProfileTab('acme.tab', 'Acme tab', Fill::html('<b>probe:tab</b>'))];
    }
}

final class PageHooksWidgetProbe
{
    public function handle(FilterDashboardWidgets $hook): array
    {
        return [...$hook->value, new DashboardWidget('acme.widget', 'Acme widget', Fill::html('<b>probe:widget</b>'))];
    }
}

beforeEach(function (): void {
    useAirside();
    airsideFlightsBaseline();
    $this->withoutVite();
    $this->fixture = airsideDispatchFixture();
    $this->actingAs($this->fixture['user']);
});

it('gives a page its top, header and bottom places with the page key and record', function (): void {
    Hooks::listen(SlotPage::class, PageHooksProbe::class);
    $news = News::factory()->create(['subject' => 'Hooked']);

    $this->get(route('frontend.news.show', $news))->assertOk()->assertSeeInOrder([
        'probe:top:news:Hooked', 'probe:header:news:Hooked', 'probe:bottom:news:Hooked',
    ], false);
});

it('keeps the header place after a Livewire update', function (): void {
    Hooks::listen(SlotPage::class, PageHooksProbe::class);

    Livewire::test(TourList::class)
        ->assertSee('probe:header:tours:-', false)
        ->call('refreshTours')
        ->assertSee('probe:header:tours:-', false);
});

it('adds account menu entries, flight cards, row badges and profile tabs', function (): void {
    Hooks::listen(SlotMenuItems::class, PageHooksAccountProbe::class);
    Hooks::listen(SlotFlightCards::class, PageHooksFlightCardProbe::class);
    Hooks::listen(FilterProfileTabs::class, PageHooksTabProbe::class);
    Hooks::listen(SlotFlightRowBadges::class, PageHooksRowBadgeProbe::class);

    $this->get('/flights/'.$this->fixture['flight']->id)
        ->assertSee('probe:account', false)
        ->assertSeeInOrder(['probe:row:'.$this->fixture['flight']->id, 'probe:side:'.$this->fixture['flight']->id], false);
    $this->get(route('frontend.profile.index'))->assertSee('Acme tab')->assertSee('probe:tab', false);
    Livewire::test(FlightManifest::class)->call('$refresh')->assertSee('probe:badge:'.$this->fixture['flight']->id, false);
});

it('gives a tour its card places and its page row', function (): void {
    tourSettingsBaseline();
    ['bundle' => $bundle, 'user' => $user] = makeTour(2);
    Hooks::listen(SlotTour::class, PageHooksTourProbe::class);
    $this->actingAs($user);

    Livewire::test(TourList::class)
        ->call('refreshTours')
        ->assertSeeInOrder(['probe:card.body:'.$bundle->id, 'probe:card.actions:'.$bundle->id], false);

    $this->get(route('frontend.tours.show', $bundle->id))->assertSee('probe:row:'.$bundle->id, false);
});

it('gives a logbook row a badge inside its link and a line outside it', function (): void {
    Hooks::listen(SlotPirepRow::class, PageHooksPirepProbe::class);
    $id = Pirep::factory()->create(['user_id' => $this->fixture['user']->id])->id;

    $this->get(route('frontend.pireps.index'))->assertSeeInOrder(['probe:badges:'.$id, '</a>', 'probe:line:'.$id], false);
});

it('places addon cards on the PIREP page', function (): void {
    Hooks::listen(SlotPirepCards::class, PageHooksPirepProbe::class);
    $id = Pirep::factory()->create(['user_id' => $this->fixture['user']->id])->id;

    $this->get(route('frontend.pireps.show', $id))
        ->assertSeeInOrder(['probe:row:'.$id, 'pirep-timeline-title', 'probe:side:'.$id], false);
});

it('places and draws an addon dashboard widget', function (): void {
    Hooks::listen(FilterDashboardWidgets::class, PageHooksWidgetProbe::class);

    Livewire::test(DashboardBoard::class)
        ->call('loadLayout', null)
        ->assertDontSee('probe:widget', false)
        ->call('addWidget', 'acme.widget')
        ->assertSet('grid', fn (array $ids): bool => in_array('acme.widget', $ids, true))
        ->assertSee('probe:widget', false);
});

it('draws content below the login and register forms', function (): void {
    Hooks::listen(SlotAuthForm::class, PageHooksAuthProbe::class);
    auth()->logout();

    $this->get('/login')->assertSee('probe:auth:login', false);
    $this->get('/register')->assertSee('probe:auth:register', false);
});
