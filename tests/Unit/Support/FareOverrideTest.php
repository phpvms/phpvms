<?php

declare(strict_types=1);

use App\Enums\FareOverrideType;
use App\Support\FareOverride;

it('reads an amount or a percentage', function (int|float|string $text, float $value, FareOverrideType $type, string $written): void {
    $override = FareOverride::parse($text);

    expect($override->value)->toBe($value)
        ->and($override->type)->toBe($type)
        ->and((string) $override)->toBe($written);
})->with([
    'amount'             => ['50', 50.0, FareOverrideType::Amount, '50'],
    'number'             => [130, 130.0, FareOverrideType::Amount, '130'],
    'decimals'           => ['12.50', 12.5, FareOverrideType::Amount, '12.5'],
    'zero'               => ['0', 0.0, FareOverrideType::Amount, '0'],
    'percentage'         => ['50%', 50.0, FareOverrideType::Percent, '50%'],
    'decimal percentage' => ['112.5%', 112.5, FareOverrideType::Percent, '112.5%'],
    'spaces'             => [' 88 % ', 88.0, FareOverrideType::Percent, '88%'],
    'increase'           => ['+10%', 110.0, FareOverrideType::Percent, '110%'],
    'decrease'           => ['-5%', 95.0, FareOverrideType::Percent, '95%'],
    'decrease to zero'   => ['-100%', 0.0, FareOverrideType::Percent, '0%'],
]);

it('reads blank text as no override', function (?string $text): void {
    expect(FareOverride::parse($text))->toBeNull();
})->with([null, '', '  ']);

it('refuses what cannot be a fare', function (string $text): void {
    FareOverride::parse($text);
})->with(['abc', '-5', '-150%', '1,200', '%', '100000000'])->throws(InvalidArgumentException::class);

it('applies to a value', function (): void {
    expect(FareOverride::parse('50%')->applyTo(200))->toBe(100.0)
        ->and(FareOverride::parse('+10%')->applyTo(200))->toEqualWithDelta(220.0, 0.0001)
        ->and(FareOverride::parse('150')->applyTo(200))->toBe(150.0);
});

it('takes a plain number when the type is given', function (): void {
    expect(FareOverride::toColumns(['price' => '50', 'price_type' => 'percent']))
        ->toBe(['price' => 50.0, 'price_type' => FareOverrideType::Percent])
        ->and(FareOverride::toColumns(['price' => null, 'price_type' => 'percent'])['price'])->toBeNull();
});

it('refuses a bad number or type even when the type is given', function (string $price, string $type): void {
    FareOverride::toColumns(['price' => $price, 'price_type' => $type]);
})->with([['50%', 'amount'], ['-5', 'amount'], ['50', 'seats']])->throws(InvalidArgumentException::class);
