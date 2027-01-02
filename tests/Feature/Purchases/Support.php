<?php

declare(strict_types=1);

use App\Contracts\Model;
use App\Contracts\Purchasable;
use App\Models\Airline;
use App\Models\File;
use App\Models\JournalTransaction;
use App\Models\User;
use App\Services\FinanceService;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;

/**
 * Anything but a file, to prove PurchaseService doesn't care what it sells.
 */
class SellableRank extends Model implements Purchasable
{
    protected $table = 'ranks';

    public function purchasePrice(): ?int
    {
        return 500;
    }

    public function purchaseName(): string
    {
        return 'A rank';
    }

    public function isPurchasable(): bool
    {
        return true;
    }
}

function pilotWith(int $balance): User
{
    $user = User::factory()->create();

    if ($balance > 0) {
        app(FinanceService::class)->creditToJournal($user->journal, new Money($balance), $user, 'Pay', 'Pilot Pay', 'pilot_pay');
    }

    return $user;
}

function pricedFile(int $price, array $attrs = []): File
{
    return File::factory()->create([
        'price'          => $price,
        'ref_model_type' => Airline::class,
        'ref_model_id'   => Airline::factory()->create()->id,
        ...$attrs,
    ]);
}

/**
 * @return Builder<JournalTransaction>
 */
function purchaseTransactions(): Builder
{
    return JournalTransaction::query()->where('tags', 'purchase');
}
