<?php

declare(strict_types=1);

namespace App\Features\Finance;

use App\Support\Money;

/**
 * One cost or income of a PIREP, before it's posted to a journal.
 *
 * `$key` is what a listener matches on. `$chargeToUser` debits a cost from the
 * pilot's journal and not the airline's.
 */
final readonly class PirepFinanceLine
{
    public function __construct(
        public string $key,
        private Money $amount,
        public string $memo,
        public ?string $group,
        public string $tag,
        public bool $chargeToUser = false,
    ) {}

    /**
     * A copy, because Money changes in place
     */
    public function amount(): Money
    {
        return new Money($this->amount->getAmount());
    }

    public function withAmount(Money $amount): self
    {
        return new self($this->key, $amount, $this->memo, $this->group, $this->tag, $this->chargeToUser);
    }
}
