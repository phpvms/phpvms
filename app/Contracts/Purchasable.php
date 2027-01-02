<?php

declare(strict_types=1);

namespace App\Contracts;

/**
 * A model pilots can buy from their balance, through PurchaseService.
 */
interface Purchasable
{
    /**
     * @return mixed
     */
    public function getKey();

    /**
     * The price in the currency's subunit, or null when it is free.
     */
    public function purchasePrice(): ?int;

    /**
     * The name kept on the purchase and its transactions.
     */
    public function purchaseName(): string;

    /**
     * Whether it can be bought right now.
     */
    public function isPurchasable(): bool;
}
