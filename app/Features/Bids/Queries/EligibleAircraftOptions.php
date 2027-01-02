<?php

declare(strict_types=1);

namespace App\Features\Bids\Queries;

use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\Flight;
use App\Models\User;
use App\Support\OptionPage;
use Illuminate\Database\Eloquent\Builder;

use function Filament\Support\apply_search_constraint;
use function Filament\Support\generate_search_pattern;

/**
 * The aircraft of `EligibleAircraft` as select options, searched and paged in
 * the database so a large subfleet is never loaded whole.
 */
final readonly class EligibleAircraftOptions
{
    private const int PER_PAGE = 50;

    public function __construct(private EligibleAircraft $eligibleAircraft) {}

    /**
     * @return array{options: array<int, array{value: string|int, label: string}>, hasMore: bool}
     */
    public function page(Flight $flight, User $user, int $subfleetId, string $search, int $page): array
    {
        $search = trim($search);

        $query = $this->eligibleAircraft->for($flight, $user, $subfleetId)
            ->when($search !== '', function (Builder $query) use ($search): void {
                $pattern = generate_search_pattern($search, hasLeadingWildcard: true, hasTrailingWildcard: true, databaseConnection: $query->getConnection());

                // Null: case-insensitive on every database. The default is case-sensitive on PostgreSQL.
                $query->where(function (Builder $query) use ($pattern): void {
                    apply_search_constraint($query, 'registration', $pattern, isSearchForcedCaseInsensitive: null);
                    apply_search_constraint($query, 'icao', $pattern, 'or', isSearchForcedCaseInsensitive: null);
                    // An airport's id is not always its ICAO.
                    $query->orWhereIn('airport_id', apply_search_constraint(Airport::query()->select('id'), 'icao', $pattern, isSearchForcedCaseInsensitive: null));
                });
            })
            // Registrations may repeat; pages need a total order.
            ->orderBy('id');

        return OptionPage::fromQuery(
            $query,
            $page,
            self::PER_PAGE,
            fn (Aircraft $aircraft): string => implode(' · ', array_filter([
                $aircraft->registration,
                $aircraft->icao,
                $aircraft->airport?->icao,
            ])),
        );
    }
}
