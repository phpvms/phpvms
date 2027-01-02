<?php

declare(strict_types=1);

namespace App\Enums;

use App\Enums\Concerns\HasSelect;
use Filament\Support\Contracts\HasIcon;
use Filament\Support\Contracts\HasLabel;
use Illuminate\Support\Facades\DB;

/**
 * Reporting category for a journal transaction, derived from its tags
 * (or its legacy transaction_group for untagged rows).
 */
enum FinanceCategory: string implements HasIcon, HasLabel
{
    use HasSelect;

    case Fares = 'fares';
    case Ancillary = 'ancillary';
    case Fuel = 'fuel';
    case PilotPay = 'pilot_pay';
    case PilotPurchases = 'pilot_purchases';
    case GroundHandling = 'ground_handling';
    case AirportFees = 'airport_fees';
    case Fleet = 'fleet';
    case Expenses = 'expenses';
    case Other = 'other';

    public function getLabel(): string
    {
        return __('filament.finances.category.'.$this->value);
    }

    public function getIcon(): string
    {
        return match ($this) {
            self::Fares          => 'phosphor-ticket-light',
            self::Ancillary      => 'phosphor-shopping-bag-light',
            self::Fuel           => 'phosphor-gas-pump-light',
            self::PilotPay       => 'phosphor-identification-badge-light',
            self::PilotPurchases => 'phosphor-shopping-cart-light',
            self::GroundHandling => 'phosphor-truck-light',
            self::AirportFees    => 'phosphor-buildings-light',
            self::Fleet          => 'phosphor-airplane-light',
            self::Expenses       => 'phosphor-receipt-light',
            self::Other          => 'phosphor-dots-three-light',
        };
    }

    /**
     * Journal transaction tags that belong to this category.
     *
     * @return list<string>
     */
    public function tags(): array
    {
        return match ($this) {
            self::Fares          => ['fare'],
            self::Ancillary      => ['additional-sales'],
            self::Fuel           => ['fuel'],
            self::PilotPay       => ['pilot_pay'],
            self::PilotPurchases => ['purchase'],
            self::GroundHandling => ['ground_handling'],
            self::AirportFees    => ['airport'],
            self::Fleet          => ['subfleet', 'aircraft'],
            self::Expenses       => ['expense', 'expenses_daily', 'expenses_monthly'],
            self::Other          => [],
        };
    }

    /**
     * Legacy transaction_group names used by rows written before tags existed.
     *
     * @return list<string>
     */
    public function legacyGroups(): array
    {
        return match ($this) {
            self::Fares    => ['Fares'],
            self::Fuel     => ['Fuel'],
            self::PilotPay => ['Pilot Pay'],
            self::Expenses => ['Expenses'],
            default        => [],
        };
    }

    /**
     * Build a SQL CASE fragment resolving a row to a category value. Tags are
     * matched as whole items of the comma-joined list; legacy groups apply
     * only after every tag clause. All literals come from this enum.
     */
    public static function sqlCase(string $tagsColumn = 'tags', string $groupColumn = 'transaction_group'): string
    {
        $wrapped = match (DB::connection()->getDriverName()) {
            'mysql', 'mariadb' => "CONCAT(',', {$tagsColumn}, ',')",
            default            => "',' || {$tagsColumn} || ','",
        };

        $clauses = [];

        foreach (self::cases() as $category) {
            foreach ($category->tags() as $tag) {
                $clauses[] = "WHEN {$wrapped} LIKE '%,{$tag},%' THEN '{$category->value}'";
            }
        }

        foreach (self::cases() as $category) {
            $groups = $category->legacyGroups();

            if ($groups === []) {
                continue;
            }

            $list = implode(', ', array_map(fn (string $group): string => "'{$group}'", $groups));
            $clauses[] = "WHEN {$groupColumn} IN ({$list}) THEN '{$category->value}'";
        }

        return 'CASE '.implode(' ', $clauses)." ELSE '".self::Other->value."' END";
    }

    public static function fromRow(?string $value): self
    {
        return self::tryFrom($value ?? '') ?? self::Other;
    }
}
