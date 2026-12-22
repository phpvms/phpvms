<?php

declare(strict_types=1);

use App\Support\Dates;
use Carbon\Carbon;

it('lists every month when the start date is on the 31st', function (): void {
    $months = array_keys(Dates::getMonthsList(Carbon::parse('2024-01-31')));

    expect(array_slice($months, 0, 4))->toBe(['2024-01', '2024-02', '2024-03', '2024-04']);
});
