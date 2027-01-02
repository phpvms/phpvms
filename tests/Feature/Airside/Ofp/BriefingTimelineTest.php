<?php

declare(strict_types=1);

require_once __DIR__.'/Support.php';

use Illuminate\Support\Facades\Storage;

it("shows the OFP's own reports under each airport, and the network links by their names", function (): void {
    $this->withoutVite();
    Storage::fake();
    $fixture = airsideOfpFixture();

    $ofp = json_decode((string) file_get_contents(base_path('tests/data/simbrief/briefing.json')), true);
    $ofp['origin']['icao_code'] = $fixture['departure']->icao;
    $ofp['destination']['icao_code'] = $fixture['arrival']->icao;
    $ofp['weather']['orig_metar'] = 'DEPARTURE METAR FROM THE OFP';
    $ofp['weather']['orig_taf'] = 'DEPARTURE TAF FROM THE OFP';
    $ofp['weather']['dest_metar'] = 'ARRIVAL METAR FROM THE OFP';
    $ofp['prefile']['vatsim']['link'] = 'https://example.test/vatsim';
    Storage::put('ofp.json', (string) json_encode($ofp));
    $briefing = airsideBriefing($fixture, ['ofp_json_path' => 'ofp.json']);

    $this->actingAs($fixture['user'])
        ->get(route('frontend.ofp.briefing', $briefing->id))
        ->assertOk()
        ->assertSeeInOrder(['DEPARTURE METAR FROM THE OFP', 'DEPARTURE TAF FROM THE OFP', 'ARRIVAL METAR FROM THE OFP'])
        ->assertSee('VATSIM');
});

it("shows the OFP's alternate, not the flight's", function (): void {
    $this->withoutVite();
    Storage::fake();
    $fixture = airsideOfpFixture();
    $fixture['flight']->update(['alt_airport_id' => $fixture['departure']->id]);

    $ofp = json_decode((string) file_get_contents(base_path('tests/data/simbrief/briefing.json')), true);
    $ofp['alternate'] = [array_merge($ofp['alternate'][0] ?? $ofp['alternate'], [
        'icao_code' => 'ZZZZ',
        'metar'     => 'ALTERNATE METAR FROM THE OFP',
    ])];
    Storage::put('ofp.json', (string) json_encode($ofp));
    $briefing = airsideBriefing($fixture, ['ofp_json_path' => 'ofp.json']);

    $this->actingAs($fixture['user'])
        ->get(route('frontend.ofp.briefing', $briefing->id))
        ->assertOk()
        ->assertSee('ALTERNATE METAR FROM THE OFP');
});
