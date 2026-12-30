<?php

declare(strict_types=1);

namespace App\Features\Aircraft\Actions;

use App\Models\SimBriefAirframe;
use App\Support\Units\Mass;

class AirframeWeights
{
    /** Aircraft column => SimBrief airframe option. */
    private const array FIELDS = ['dow' => 'oew', 'zfw' => 'mzfw', 'mtow' => 'mtow', 'mlw' => 'mlw'];

    /**
     * The certified weights of an ICAO type, in the unit the site shows.
     * Empty when SimBrief has no data for it.
     *
     * @return array<string, float>
     */
    public function handle(?string $icao): array
    {
        if (blank($icao)) {
            return [];
        }

        $airframes = SimBriefAirframe::where('icao', $icao)
            ->orderBy('id')
            ->get()
            ->map(fn (SimBriefAirframe $airframe): array => [
                'name'    => $airframe->name,
                'options' => (array) json_decode((string) $airframe->options, true),
            ]);

        // A variant's airframes sit under the type too. Until the next weekly import, a site
        // can also still hold a variant's data in the type's "Default" (B738 held the BBJ2's).
        $ownType = $airframes->filter(fn (array $airframe): bool => ($airframe['options']['basetype'] ?? null) === $icao);
        $options = ($ownType->firstWhere('name', 'Default')
            ?? $ownType->first()
            ?? $airframes->firstWhere('name', 'Default')
            // Some types (A148, E110, F28) only have airframes built on another type.
            ?? $airframes->first())['options'] ?? [];

        $unit = match ($options['wgtunits'] ?? null) {
            'LBS'   => 'lbs',
            'KGS'   => 'kg',
            default => null,
        };

        if ($unit === null) {
            return [];
        }

        $weights = [];

        foreach (self::FIELDS as $column => $option) {
            if (!empty($options[$option])) {
                $weights[$column] = round(Mass::make((float) $options[$option], $unit)->toUnit(setting('units.weight')));
            }
        }

        return $weights;
    }
}
