<?php

use App\Models\Pirep;
use App\Models\User;
use Illuminate\Support\Carbon;

test('a date in JSON has the same text as the Laravel default', function (string $class): void {
    $date = Carbon::parse('2026-03-01 02:15:30.123456', 'Asia/Kolkata');

    $model = new $class();
    $model->setDateFormat('Y-m-d H:i:s.uP');
    $model->created_at = $date;

    expect($model->toArray()['created_at'])->toBe($date->toJSON());
})->with([Pirep::class, User::class]);
