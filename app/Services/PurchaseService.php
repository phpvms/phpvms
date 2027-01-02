<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Purchasable;
use App\Contracts\Service;
use App\Enums\PurchaseRefusal;
use App\Exceptions\PurchaseRefused;
use App\Models\Airline;
use App\Models\Journal;
use App\Models\Purchase;
use App\Models\User;
use App\Support\Money;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;

/**
 * Lets pilots buy things from their journal balance. Works for any Purchasable model.
 */
class PurchaseService extends Service
{
    /** Tries when another request holds the journals; each one starts over, so nothing is charged twice */
    private const int ATTEMPTS = 5;

    private const string TAG = 'purchase';

    private const string TRANSACTION_GROUP = 'Purchases';

    public function __construct(
        private readonly JournalService $journalSvc
    ) {}

    /**
     * Charge the pilot, pay their airline and record the purchase. Buying
     * something they already own returns the purchase without a charge.
     *
     * @param int $confirmedPrice The price the pilot agreed to, in the currency's subunit
     *
     * @throws PurchaseRefused
     */
    public function buy(User $user, Model&Purchasable $item, int $confirmedPrice): Purchase
    {
        $journalId = $this->journalFor($user)->id;
        $airline = $user->airline()->first();
        $airlineJournalId = $airline instanceof Airline ? $this->journalFor($airline)->id : null;

        try {
            return DB::transaction(function () use ($user, $item, $confirmedPrice, $journalId, $airlineJournalId): Purchase {
                // Has to be the first query: on MySQL an earlier plain read would fix the
                // snapshot, and the balance below could miss a purchase made meanwhile.
                $journals = $this->lockJournals($journalId, $airlineJournalId);

                $owned = $this->purchaseQuery($user, $item)->first();
                if ($owned !== null) {
                    return $owned;
                }

                $current = $item->newQuery()->whereKey($item->getKey())->lockForUpdate()->first();
                if (!$current instanceof Purchasable || !$current->isPurchasable()) {
                    throw new PurchaseRefused(PurchaseRefusal::Unavailable);
                }

                $price = (int) $current->purchasePrice();
                if ($price !== $confirmedPrice) {
                    throw new PurchaseRefused(PurchaseRefusal::PriceChanged);
                }

                // From the transactions, as the stored balance can be stale
                $journal = $journals->findOrFail($journalId);
                if ($journal->getBalance()->getAmount() < $price) {
                    throw new PurchaseRefused(PurchaseRefusal::InsufficientBalance);
                }

                $memo = 'Purchase: '.$current->purchaseName();
                $this->post($journal, null, $price, $current, $memo);

                if ($airlineJournalId !== null) {
                    $this->post($journals->findOrFail($airlineJournalId), $price, null, $current, $memo);
                }

                return Purchase::create([
                    'user_id'            => $user->id,
                    'item_type'          => $item->getMorphClass(),
                    'item_id'            => (string) $item->getKey(),
                    'item_name'          => $current->purchaseName(),
                    'amount'             => $price,
                    'currency'           => $journal->currency,
                    'journal_id'         => $journalId,
                    'airline_journal_id' => $airlineJournalId,
                ]);
            }, self::ATTEMPTS);
        } catch (UniqueConstraintViolationException) {
            return $this->purchaseQuery($user, $item)->firstOrFail();
        }
    }

    /**
     * Give the pilot back what they paid, take it from the airline that got it, and
     * remove the purchase. Does nothing when it was already refunded.
     */
    public function refund(Purchase $purchase): void
    {
        DB::transaction(function () use ($purchase): void {
            $journals = $this->lockJournals($purchase->journal_id, $purchase->airline_journal_id);

            $current = Purchase::query()->lockForUpdate()->find($purchase->id);
            if ($current === null) {
                return;
            }

            $item = $current->item()->first();
            $memo = 'Refund: '.$current->item_name;

            $journal = $journals->find($current->journal_id);
            if ($journal instanceof Journal) {
                $this->post($journal, $current->amount, null, $item, $memo);
            }

            $airlineJournal = $journals->find($current->airline_journal_id);
            if ($airlineJournal instanceof Journal) {
                $this->post($airlineJournal, null, $current->amount, $item, $memo);
            }

            $current->delete();
        }, self::ATTEMPTS);
    }

    public function owns(User $user, Model&Purchasable $item): bool
    {
        return $this->purchaseQuery($user, $item)->exists();
    }

    /**
     * Which of the given items the pilot owns
     *
     * @param  string           $itemType The model's morph class
     * @param  list<int|string> $ids
     * @return list<string>
     */
    public function ownedIds(User $user, string $itemType, array $ids): array
    {
        return array_values(Purchase::query()
            ->where('user_id', $user->id)
            ->where('item_type', $itemType)
            ->whereIn('item_id', array_map(strval(...), $ids))
            ->pluck('item_id')
            ->all());
    }

    /**
     * What the pilot can spend, from their transactions
     */
    public function balance(User $user): Money
    {
        $journal = $user->journal()->first();

        return $journal instanceof Journal ? $journal->getBalance() : new Money(0);
    }

    private function post(Journal $journal, ?int $credit, ?int $debit, ?Model $item, string $memo): void
    {
        $this->journalSvc->post(
            $journal,
            $credit === null ? null : new Money($credit),
            $debit === null ? null : new Money($debit),
            $item,
            $memo,
            null,
            self::TRANSACTION_GROUP,
            self::TAG,
        );
    }

    private function journalFor(User|Airline $owner): Journal
    {
        $journal = $owner->journal()->first()
            ?? $owner->unsetRelation('journal')->initJournal(setting('units.currency', 'USD'));

        assert($journal instanceof Journal);

        return $journal;
    }

    /**
     * Always in id order, so two purchases cannot wait on each other
     *
     * @return Collection<int, Journal>
     */
    private function lockJournals(?int ...$ids): Collection
    {
        return Journal::query()
            ->whereKey(array_filter($ids))
            ->orderBy('id')
            ->lockForUpdate()
            ->get();
    }

    /**
     * @return Builder<Purchase>
     */
    private function purchaseQuery(User $user, Model&Purchasable $item): Builder
    {
        return Purchase::query()
            ->where('user_id', $user->id)
            ->where('item_type', $item->getMorphClass())
            ->where('item_id', (string) $item->getKey());
    }
}
