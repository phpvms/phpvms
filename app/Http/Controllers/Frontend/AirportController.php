<?php

namespace App\Http\Controllers\Frontend;

use App\Contracts\Controller;
use App\Http\Data\DownloadListData;
use App\Models\Flight;
use App\Models\User;
use App\Services\AirportService;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Laracasts\Flash\Flash;

class AirportController extends Controller
{
    /**
     * Show the airport
     */
    public function show(string $id, Request $request): RedirectResponse|View
    {
        // Support retrieval of deleted relationships
        $with_flights = [
            'airline'     => fn (Relation $query) => $query->withTrashed(),
            'arr_airport' => fn (Relation $query) => $query->withTrashed(),
            'dpt_airport' => fn (Relation $query) => $query->withTrashed(),
        ];

        // The stored id first (a catalog id is case-sensitive), then the ICAO for older links.
        $airport = app(AirportService::class)->findAirport($id);
        if (!$airport) {
            Flash::error(__('airports.not_found'));

            return redirect(route('frontend.dashboard.index'));
        }

        $airport->load('files');
        $id = $airport->id;

        $inbound_flights = Flight::with($with_flights)
            ->where('arr_airport_id', $id)
            ->visible()
            ->get();

        $outbound_flights = Flight::with($with_flights)
            ->where('dpt_airport_id', $id)
            ->visible()
            ->get();

        $user = $request->user();

        return view('airports.show', [
            'airport'          => $airport,
            'inbound_flights'  => $inbound_flights,
            'outbound_flights' => $outbound_flights,
            'purchases'        => $user instanceof User ? DownloadListData::for($user, $airport->files) : null,
        ]);
    }
}
