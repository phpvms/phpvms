<?php

declare(strict_types=1);

use App\Models\Airline;
use App\Models\Award;
use App\Models\User;
use App\Models\UserAward;
use App\Widgets\LatestAwards;
use Illuminate\Support\Facades\DB;

require_once __DIR__.'/../Support.php';

beforeEach(function (): void {
    useAirside();
    $this->withoutVite();
});

it('loads each pilot airline with the awards instead of once per row', function (): void {
    $award = Award::factory()->create();

    foreach (range(1, 3) as $_) {
        $user = User::factory()->create(['airline_id' => Airline::factory()->create()->id]);
        UserAward::create(['user_id' => $user->id, 'award_id' => $award->id]);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    $html = (new LatestAwards())->run()->render();
    $airlineQueries = collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'from "airlines"') || str_contains($query['query'], 'from `airlines`'));
    DB::disableQueryLog();

    expect($airlineQueries)->toHaveCount(1)
        ->and($html)->toContain(UserAward::with('user.airline')->first()->user->ident);
});
