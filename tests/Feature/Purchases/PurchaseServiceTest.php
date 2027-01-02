<?php

declare(strict_types=1);

use App\Enums\PurchaseRefusal;
use App\Exceptions\PurchaseRefused;
use App\Models\File;
use App\Models\Journal;
use App\Models\Purchase;
use App\Models\Rank;
use App\Models\User;
use App\Services\PurchaseService;

require_once __DIR__.'/Support.php';

function refusalOf(Closure $buy): ?PurchaseRefusal
{
    try {
        $buy();
    } catch (PurchaseRefused $purchaseRefused) {
        return $purchaseRefused->reason;
    }

    return null;
}

beforeEach(function (): void {
    $this->svc = app(PurchaseService::class);
});

it('moves the price from the pilot to their airline', function (): void {
    $user = pilotWith(100000);
    $purchase = $this->svc->buy($user, $file = pricedFile(80000), 80000);

    expect($purchase->amount)->toBe(80000)
        ->and($purchase->item_name)->toBe($file->name)
        ->and($user->journal->refresh()->balance->getAmount())->toBe(20000)
        ->and($user->airline->journal->refresh()->balance->getAmount())->toBe(80000)
        ->and(purchaseTransactions()->count())->toBe(2)
        ->and($this->svc->owns($user, $file))->toBeTrue()
        ->and($this->svc->owns(User::factory()->create(), $file))->toBeFalse();
});

it('allows spending the exact balance', function (): void {
    $user = pilotWith(800);
    $this->svc->buy($user, pricedFile(800), 800);

    expect($this->svc->balance($user)->getAmount())->toBe(0);
});

it('refuses one cent short', function (): void {
    $user = pilotWith(799);
    $file = pricedFile(800);

    expect(refusalOf(fn () => $this->svc->buy($user, $file, 800)))->toBe(PurchaseRefusal::InsufficientBalance)
        ->and(Purchase::count())->toBe(0)
        ->and(purchaseTransactions()->count())->toBe(0);
});

it('ignores a stale stored balance', function (): void {
    $user = pilotWith(100);
    Journal::whereKey($user->journal->id)->update(['balance' => 100000]);

    expect(refusalOf(fn () => $this->svc->buy($user, pricedFile(800), 800)))->toBe(PurchaseRefusal::InsufficientBalance)
        ->and($this->svc->balance($user)->getAmount())->toBe(100);
});

it('charges once when bought twice', function (): void {
    $user = pilotWith(2000);
    $file = pricedFile(800);

    expect($this->svc->buy($user, $file, 800)->id)->toBe($this->svc->buy($user, $file, 800)->id)
        ->and($this->svc->balance($user)->getAmount())->toBe(1200);
});

it('returns the purchase even if the price changed since', function (): void {
    $user = pilotWith(2000);
    $file = pricedFile(800);
    $purchase = $this->svc->buy($user, $file, 800);
    $file->update(['price' => 900]);

    expect($this->svc->buy($user, $file, 800)->id)->toBe($purchase->id);
});

it('refuses a price the pilot did not see', function (): void {
    expect(refusalOf(fn () => $this->svc->buy(pilotWith(2000), pricedFile(900), 800)))->toBe(PurchaseRefusal::PriceChanged)
        ->and(Purchase::count())->toBe(0);
});

it('refuses a file that changed after it was loaded', function (Closure $change): void {
    $file = pricedFile(800);
    $change(File::find($file->id));

    expect(refusalOf(fn () => $this->svc->buy(pilotWith(2000), $file, 800)))->toBe(PurchaseRefusal::Unavailable);
})->with([
    'now free'      => [fn (File $file) => $file->update(['price' => null])],
    'deleted'       => [fn (File $file) => $file->delete()],
    'owner deleted' => [fn (File $file) => $file->owner->delete()],
]);

it('refunds the amount paid, not the current price', function (): void {
    $user = pilotWith(800);
    $file = pricedFile(800);
    $purchase = $this->svc->buy($user, $file, 800);
    $file->update(['price' => 900]);

    $this->svc->refund($purchase);

    expect($user->journal->refresh()->balance->getAmount())->toBe(800)
        ->and($user->airline->journal->refresh()->balance->getAmount())->toBe(0)
        ->and($this->svc->owns($user, $file))->toBeFalse()
        ->and(purchaseTransactions()->count())->toBe(4);
});

it('refunds once when two admins refund', function (): void {
    $user = pilotWith(800);
    $first = $this->svc->buy($user, pricedFile(800), 800);
    $second = Purchase::find($first->id);

    $this->svc->refund($first);
    $this->svc->refund($second);

    expect($this->svc->balance($user)->getAmount())->toBe(800);
});

it('can be bought again after a refund', function (): void {
    $user = pilotWith(800);
    $file = pricedFile(800);

    $this->svc->refund($this->svc->buy($user, $file, 800));
    $this->svc->buy($user, $file, 800);

    expect($this->svc->owns($user, $file))->toBeTrue();
});

it('gives a pilot without a journal a new one', function (): void {
    $user = pilotWith(0);
    $user->journal->delete();

    expect($this->svc->balance($user)->getAmount())->toBe(0)
        ->and(refusalOf(fn () => $this->svc->buy($user, pricedFile(800), 800)))->toBe(PurchaseRefusal::InsufficientBalance)
        ->and($user->journal()->exists())->toBeTrue();
});

it('charges a pilot whose airline is gone', function (): void {
    $user = pilotWith(800);
    $user->update(['airline_id' => 999999]);

    $purchase = $this->svc->buy($user, pricedFile(800), 800);

    expect($purchase->airline_journal_id)->toBeNull()
        ->and($this->svc->balance($user)->getAmount())->toBe(0);

    $this->svc->refund($purchase);
    expect($this->svc->balance($user)->getAmount())->toBe(800);
});

it('sells another kind of item', function (): void {
    $user = pilotWith(800);
    $item = SellableRank::query()->findOrFail(Rank::factory()->create()->id);

    $this->svc->buy($user, $item, 500);

    expect($this->svc->owns($user, $item))->toBeTrue()
        ->and($this->svc->ownedIds($user, $item->getMorphClass(), [$item->getKey(), 424242]))->toBe([(string) $item->getKey()])
        ->and($this->svc->ownedIds($user, File::class, [$item->getKey()]))->toBe([]);
});
