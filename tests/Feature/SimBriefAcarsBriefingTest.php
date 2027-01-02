<?php

declare(strict_types=1);

use App\Models\Flight;
use App\Models\SimBrief;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

it('returns the briefing for a flight id or SimBrief id, to the owner only', function (): void {
    Storage::fake();
    Storage::put('ofp.json', '{"a":1}');

    $owner = User::factory()->create();
    $flight = Flight::factory()->create();
    $simbrief = SimBrief::factory()->create([
        'user_id'       => $owner->id,
        'flight_id'     => $flight->id,
        'ofp_json_path' => 'ofp.json',
    ]);

    apiAs($owner);
    foreach ([$flight->id, $simbrief->id] as $id) {
        $this->get('/api/flights/'.$id.'/briefing')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/json')
            ->assertContent('{"a":1}');
    }

    apiAs(User::factory()->create());
    $this->get('/api/flights/'.$simbrief->id.'/briefing')->assertNotFound();
});
