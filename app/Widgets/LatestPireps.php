<?php

namespace App\Widgets;

use App\Contracts\Widget;
use App\Enums\PirepState;
use App\Models\Pirep;
use Illuminate\Contracts\View\Factory;
use Illuminate\View\View;

/**
 * Show the latest PIREPs in a view
 * sorted nicely by their submit time
 */
class LatestPireps extends Widget
{
    protected $config = [
        'count' => 5,
    ];

    /**
     * @return Factory|View
     */
    public function run(): Factory|\Illuminate\Contracts\View\View
    {
        $pireps = Pirep::query()
            ->with(['airline', 'aircraft', 'user', 'dpt_airport', 'arr_airport'])
            ->whereNotIn('state', [
                PirepState::DRAFT,
                PirepState::IN_PROGRESS,
                PirepState::CANCELLED,
            ])
            ->orderBy('submitted_at', 'desc')
            ->take($this->config['count'])
            ->get();

        return view('widgets.latest_pireps', [
            'config' => $this->config,
            'pireps' => $pireps,
        ]);
    }
}
