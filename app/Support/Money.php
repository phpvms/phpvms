<?php

namespace App\Support;

use Akaunting\Money\Currency;
use Akaunting\Money\Money as MoneyBase;
use InvalidArgumentException;
use OutOfBoundsException;
use Stringable;
use UnexpectedValueException;

/**
 * Compositional wrapper to MoneyPHP with some helpers
 */
class Money implements Stringable
{
    public MoneyBase $money;

    public ?int $subunit_amount = null;

    public static ?array $iso_currencies = null;

    public static ?int $subunit_multiplier = null;

    /**
     * Create a new Money instance, passing in the amount in the subunit, e.,g, $5, you pass in 500)
     *
     * @param mixed $amount The amount, in pennies
     *
     * @throws UnexpectedValueException
     */
    public static function create(mixed $amount): MoneyBase
    {
        return new MoneyBase($amount, static::currency());
    }

    /**
     * Create from a whole amount (e.g, dollars and cents - 50.05)
     *
     * @param int|float|string|null $amount The amount in dollar
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    public static function createFromAmount(int|float|string|null $amount): self
    {
        return new self(
            static::convertToSubunit($amount)
        );
    }

    /**
     * Convert a whole unit into it's subunit, e,g: dollar to cents
     */
    public static function convertToSubunit(int|float|string|null $amount): int
    {
        $currency = setting('units.currency', 'USD');

        return (int) round($amount * config('money.currencies.'.$currency.'.subunit'));
    }

    /**
     * Create a new currency object using the currency setting
     * Fall back to USD if it's not valid
     *
     *
     * @throws OutOfBoundsException
     */
    public static function currency(): Currency
    {
        try {
            return new Currency(setting('units.currency', 'USD'));
        } catch (OutOfBoundsException) {
            return new Currency('USD');
        }
    }

    /**
     * Money constructor.
     *
     *
     * @throws UnexpectedValueException
     */
    public function __construct(mixed $amount)
    {
        $this->money = static::create($amount);
    }

    /**
     * Return the amount of currency in smallest denomination
     */
    public function getAmount(): float|int
    {
        return $this->money->getAmount();
    }

    /**
     * Alias of getAmount()
     */
    public function toAmount(): float|int
    {
        return $this->getAmount();
    }

    /**
     * Returns the value in whole amounts, e.g: 100.00
     * instead of returning in the smallest denomination
     */
    public function getValue(): float
    {
        return $this->money->getValue();
    }

    /**
     * Alias of getValue()
     */
    public function toValue(): float
    {
        return $this->getValue();
    }

    public function getInstance(): MoneyBase
    {
        return $this->money;
    }

    public function getPrecision(): int
    {
        return $this->money->getCurrency()->getPrecision();
    }

    public function __toString(): string
    {
        return $this->money->format();
    }

    /**
     * Add an amount
     *
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    public function add(self|int|float|string|null $amount): static
    {
        if (!($amount instanceof self)) {
            $amount = static::createFromAmount($amount);
        }

        $this->money = $this->money->add($amount->money);

        return $this;
    }

    /**
     * @throws OutOfBoundsException
     * @throws InvalidArgumentException
     */
    public function addPercent(int|float|string|null $percent): static
    {
        if (!is_numeric($percent)) {
            $percent = (float) $percent;
        }

        $amount = $this->money->multiply($percent / 100);
        $this->money = $this->money->add($amount);

        return $this;
    }

    /**
     * Subtract an amount
     *
     *
     *
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    public function subtract(self|int|float|string|null $amount): static
    {
        if (!($amount instanceof self)) {
            $amount = static::createFromAmount($amount);
        }

        $this->money = $this->money->subtract($amount->money);

        return $this;
    }

    /**
     * Multiply by an amount
     *
     *
     *
     * @throws UnexpectedValueException
     * @throws OutOfBoundsException
     * @throws InvalidArgumentException
     */
    public function multiply(int|float $amount): static
    {
        $this->money = $this->money->multiply($amount);

        return $this;
    }

    /**
     * Divide by an amount
     *
     *
     *
     * @throws OutOfBoundsException
     * @throws InvalidArgumentException
     */
    public function divide(int|float $amount): static
    {
        $this->money = $this->money->divide($amount, PHP_ROUND_HALF_EVEN);

        return $this;
    }

    /**
     * @throws UnexpectedValueException
     * @throws InvalidArgumentException
     */
    public function equals(self|MoneyBase|int|float|string|null $money): bool
    {
        if ($money instanceof self) {
            return $this->money->equals($money->money);
        }

        if ($money instanceof MoneyBase) {
            return $this->money->equals($money);
        }

        $money = static::convertToSubunit($money);

        return $this->money->equals(static::create($money));
    }
}
