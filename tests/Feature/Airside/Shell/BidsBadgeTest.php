<?php

declare(strict_types=1);

require_once __DIR__.'/../Support.php';

use App\Enums\NavigationTarget;
use App\Models\Bid;
use App\Models\NavigationItem;

// The Bids label, then the TallStackUI side-bar badge wrapper and pill.
const BIDS_BADGE = '/>Bids<\/span>\s*<span[^>]*>\s*<span[^>]*bg-primary-500[^>]*>\s*';

beforeEach(function (): void {
    $this->pilot = useAirside();
    $this->withoutVite();

    NavigationItem::factory()->create([
        'name'         => 'Bids',
        'label'        => 'ui.nav_bids',
        'target_type'  => NavigationTarget::ROUTE,
        'target_value' => 'frontend.flights.bids',
        'public'       => false,
    ]);
});

it("shows the pilot's bid count on the Bids item", function (): void {
    Bid::factory()->count(3)->create(['user_id' => $this->pilot->id]);

    $html = $this->actingAs($this->pilot)->get('/airside-probe/pilot')->assertOk()->getContent();
    expect($html)->toMatch(BIDS_BADGE.'3\s*</s');
});

it('shows no badge without bids', function (): void {
    $html = $this->actingAs($this->pilot)->get('/airside-probe/pilot')->assertOk()->assertSee('Bids')->getContent();

    expect($html)->not->toMatch(substr(BIDS_BADGE, 0, -3).'/s');
});
