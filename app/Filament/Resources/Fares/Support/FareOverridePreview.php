<?php

declare(strict_types=1);

namespace App\Filament\Resources\Fares\Support;

use App\Models\Fare;
use App\Models\FareOverridePivot;
use App\Models\Subfleet;
use App\Support\FareOverride;
use Illuminate\Database\Eloquent\Collection;

use function Filament\Support\format_money;

/**
 * What an override replaces and what it results in. A subfleet override starts
 * from the fare. A flight override starts from the value each subfleet the
 * flight can use gives the fare, so there can be several answers.
 */
final readonly class FareOverridePreview
{
    /** @param list<array{label: string, old: float, new: float}> $results one per subfleet; a single unnamed one when no subfleet matters */
    private function __construct(private string $field, private array $results) {}

    /** @param Collection<int, Subfleet>|null $subfleets what the flight can use, with fares; null for a subfleet override */
    public static function make(Fare $fare, ?Collection $subfleets, string $field, ?FareOverride $override): self
    {
        $pivot = new FareOverridePivot($override instanceof FareOverride
            ? [$field => $override->value, $field.'_type' => $override->type]
            : []);

        if (!$subfleets instanceof Collection) {
            $trace = FareTrace::resolve($fare, subfleetPivot: $pivot)[$field];

            return new self($field, [['label' => '', 'old' => (float) $trace['base'], 'new' => (float) $trace['value']]]);
        }

        $results = [];
        foreach ($subfleets as $subfleet) {
            $subfleetFare = $subfleet->fares->firstWhere('id', $fare->id);

            // Pricing uses the flight's own fares for a subfleet that has none,
            // and leaves out a fare the subfleet's list does not have.
            if ($subfleetFare === null && $subfleet->fares->isNotEmpty()) {
                continue;
            }

            $trace = FareTrace::resolve($subfleetFare ?? $fare, $subfleetFare?->pivot, $pivot)[$field];
            $results[] = [
                'label' => $subfleet->name.' ('.$subfleet->type.')',
                'old'   => (float) ($trace['subfleet']['value'] ?? $trace['base']),
                'new'   => (float) $trace['value'],
            ];
        }

        // No subfleet has this fare: the override applies to the fare itself.
        if ($results === []) {
            $trace = FareTrace::resolve($fare, flightPivot: $pivot)[$field];
            $results[] = ['label' => '', 'old' => (float) $trace['base'], 'new' => (float) $trace['value']];
        }

        return new self($field, $results);
    }

    /** "$200", or "$200 – $250" when the subfleets differ. */
    public function inherited(): string
    {
        return $this->range('old');
    }

    /** "$200 → $150", with a range on either side when the subfleets differ. */
    public function change(): string
    {
        return $this->range('old').' → '.$this->range('new');
    }

    /**
     * One line per subfleet when they start from different values, else one line.
     *
     * @return list<string>
     */
    public function lines(bool $overridden): array
    {
        if (count(array_unique(array_column($this->results, 'old'))) === 1) {
            return [$overridden ? $this->change() : $this->inherited()];
        }

        $lines = [];
        foreach ($this->results as $result) {
            $lines[] = $result['label'].': '.$this->format($result['old']).($overridden ? ' → '.$this->format($result['new']) : '');
        }

        return $lines;
    }

    private function range(string $side): string
    {
        $values = array_column($this->results, $side);
        $low = $this->format(min($values));
        $high = $this->format(max($values));

        return $low === $high ? $low : $low.' – '.$high;
    }

    private function format(float $value): string
    {
        return $this->field === 'capacity'
            ? number_format($value)
            : format_money($value, setting('units.currency', 'USD'));
    }
}
