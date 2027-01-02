<?php

declare(strict_types=1);

use App\Models\Airline;
use App\Models\File;
use App\Models\Purchase;
use App\Services\FinanceService;
use Illuminate\Database\UniqueConstraintViolationException;

it('treats an empty or zero price as free', function (): void {
    expect(File::factory()->create(['price' => 0])->refresh()->price)->toBeNull()
        ->and(File::factory()->create()->refresh()->isPriced())->toBeFalse()
        ->and(File::factory()->create(['price' => 80000])->refresh()->purchasePrice())->toBe(80000);
});

it('can only be bought while priced and its owner is not deleted', function (): void {
    $airline = Airline::factory()->create();
    $attrs = ['ref_model_type' => Airline::class, 'ref_model_id' => $airline->id];
    $file = File::factory()->create([...$attrs, 'price' => 100]);

    expect($file->isPurchasable())->toBeTrue()
        ->and(File::factory()->create($attrs)->isPurchasable())->toBeFalse();

    $airline->delete();
    expect($file->fresh()->isPurchasable())->toBeFalse();
});

it('refuses a second purchase row for the same pilot and item', function (): void {
    $purchase = Purchase::factory()->create();
    Purchase::factory()->create($purchase->only('user_id', 'item_type', 'item_id'));
})->throws(UniqueConstraintViolationException::class);

it('relabels purchases when the currency changes', function (): void {
    $purchase = Purchase::factory()->create(['currency' => 'USD', 'amount' => 500]);

    app(FinanceService::class)->changeJournalCurrencies('EUR');

    expect($purchase->refresh()->currency)->toBe('EUR')
        ->and($purchase->amount)->toBe(500);
});
