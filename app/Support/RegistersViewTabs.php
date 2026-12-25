<?php

declare(strict_types=1);

namespace App\Support;

use Closure;
use InvalidArgumentException;

/**
 * The addon tab list behind PirepViewTabRegistry and AircraftViewTabRegistry.
 * The using class documents its keys and names itself, with article, in `SUBJECT`.
 */
trait RegistersViewTabs
{
    /**
     * Registered tabs keyed by id — last registration wins, so a tab can be
     * deliberately replaced. Replacing keeps the original insertion position,
     * which is what makes `ordered()` deterministic for equal `order` values.
     *
     * @var array<string, array<string, mixed>>
     */
    private array $tabs = [];

    /**
     * Register (or, on a duplicate id, replace) a tab.
     *
     * @param array<string, mixed> $tab
     */
    public function register(array $tab): self
    {
        if (empty($tab['id']) || !is_string($tab['id'])) {
            throw new InvalidArgumentException(self::SUBJECT.' view tab requires a string "id".');
        }

        if (empty($tab['view']) || !is_string($tab['view'])) {
            throw new InvalidArgumentException(self::SUBJECT.' view tab requires a string "view".');
        }

        if (!isset($tab['label']) || !is_string($tab['label']) && !$tab['label'] instanceof Closure) {
            throw new InvalidArgumentException(self::SUBJECT.' view tab requires a string or Closure "label".');
        }

        if (isset($tab['badge']) && !(is_string($tab['badge']) || is_int($tab['badge']) || $tab['badge'] instanceof Closure)) {
            throw new InvalidArgumentException(self::SUBJECT.' view tab "badge" must be a string, an int or a Closure.');
        }

        if (isset($tab['visible']) && !$tab['visible'] instanceof Closure) {
            throw new InvalidArgumentException(self::SUBJECT.' view tab "visible" must be a Closure.');
        }

        if (isset($tab['order']) && !is_int($tab['order'])) {
            throw new InvalidArgumentException(self::SUBJECT.' view tab "order" must be an int.');
        }

        $tab['order'] ??= 100;

        $this->tabs[$tab['id']] = $tab;

        return $this;
    }

    /**
     * Every registered tab, ascending by `order`. `usort` is stable as of PHP
     * 8.0, so equal orders keep registration order.
     *
     * @return array<int, array<string, mixed>>
     */
    public function ordered(): array
    {
        $tabs = array_values($this->tabs);
        usort($tabs, static fn (array $a, array $b): int => $a['order'] <=> $b['order']);

        return $tabs;
    }
}
