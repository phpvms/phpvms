<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Models\File;
use App\Models\User;
use App\Services\PurchaseService;
use App\Support\Money;

/**
 * What a pilot owns and can afford among the files on a page.
 */
final readonly class DownloadListData
{
    /**
     * @param Money|null   $balance  Null when no file on the page has a price
     * @param list<string> $ownedIds
     */
    private function __construct(
        public ?Money $balance,
        private array $ownedIds,
    ) {}

    /**
     * @param iterable<File> $files
     */
    public static function for(User $user, iterable $files): self
    {
        $priced = collect($files)->filter(fn (File $file): bool => $file->isPriced());

        if ($priced->isEmpty()) {
            return new self(null, []);
        }

        $purchaseSvc = app(PurchaseService::class);

        return new self(
            $purchaseSvc->balance($user),
            $purchaseSvc->ownedIds($user, new File()->getMorphClass(), array_values($priced->pluck('id')->all())),
        );
    }

    public function owns(File $file): bool
    {
        return in_array((string) $file->id, $this->ownedIds, true);
    }

    /**
     * What the pilot still has to earn, or null when they can afford the file
     */
    public function shortfall(File $file): ?Money
    {
        $missing = (int) $file->price - $this->amount();

        return $missing > 0 ? new Money($missing) : null;
    }

    public function balanceAfter(File $file): Money
    {
        return new Money($this->amount() - (int) $file->price);
    }

    private function amount(): int
    {
        return (int) $this->balance?->getAmount();
    }
}
