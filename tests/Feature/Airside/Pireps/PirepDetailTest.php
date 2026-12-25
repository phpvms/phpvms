<?php

declare(strict_types=1);

require_once __DIR__.'/../Support.php';

use App\Enums\PirepState;
use App\Features\Hooks\Facades\Hooks;
use App\Features\Hooks\Fill;
use App\Features\Pireps\PirepDetailTab;
use App\Hooks\Filters\FilterPirepDetailTabs;
use App\Hooks\Slots\SlotPirepDetail;
use App\Models\Pirep;
use Illuminate\Support\Facades\View;

final class PirepOutletProbe
{
    public function handle(SlotPirepDetail $hook): void
    {
        $hook->add(Fill::view('pireptest::probe', ['pirep' => $hook->pirep]));
    }
}

/**
 * 7.7: public access to the PIREP detail page and the `pireps.detail.main` outlet.
 */
beforeEach(function (): void {
    $this->pilot = useAirside();
    $this->withoutVite();
});

it('is public', function (): void {
    $pirep = Pirep::factory()->create(['state' => PirepState::ACCEPTED]);

    $this->get(route('frontend.pireps.show', ['id' => $pirep->id]))->assertOk();
});

it('renders the fills addons add to the pireps.detail.main hook', function (): void {
    $dir = sys_get_temp_dir().'/pirep-outlet-'.uniqid();
    mkdir($dir);
    file_put_contents($dir.'/probe.blade.php', '<p id="pirep-outlet">outlet for {{ $pirep->ident }}</p>');
    View::addNamespace('pireptest', $dir);

    Hooks::listen(SlotPirepDetail::class, PirepOutletProbe::class);

    $pirep = Pirep::factory()->create(['user_id' => $this->pilot->id]);

    $this->actingAs($this->pilot)->get(route('frontend.pireps.show', ['id' => $pirep->id]))
        ->assertOk()
        ->assertSee('outlet for '.$pirep->ident);

    unlink($dir.'/probe.blade.php');
    rmdir($dir);
});

final class PirepTabProbe
{
    public function handle(FilterPirepDetailTabs $hook): array
    {
        return [...$hook->value, new PirepDetailTab('probe.tab', 'Probe tab', Fill::html('<p id="pirep-probe-tab">tab for '.e($hook->pirep->ident).'</p>'))];
    }
}

it('draws the summary, metadata and addon tabs from the pireps.detail.tabs hook', function (): void {
    Hooks::listen(FilterPirepDetailTabs::class, PirepTabProbe::class);

    $pirep = Pirep::factory()->create(['user_id' => $this->pilot->id]);

    $this->actingAs($this->pilot)->get(route('frontend.pireps.show', ['id' => $pirep->id]))
        ->assertOk()
        ->assertSeeInOrder(['Summary', 'Metadata', 'Probe tab'])
        ->assertSee('tab for '.$pirep->ident);
});
