<?php

declare(strict_types=1);

use App\Features\Fleet\Actions\AssignFleet;
use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetAssignMode;
use App\Features\Fleet\Enums\FleetOwner;
use App\Models\Aircraft;
use App\Models\FleetAssignment;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use Illuminate\Support\Facades\DB;

/**
 * @param list<int|string> $ownerIds
 */
function assignFleet(FleetOwner $owner, array $ownerIds, FleetSelection $selection, FleetAssignMode $mode): void
{
    app(AssignFleet::class)->handle($owner, $ownerIds, $selection, $mode);
}

/**
 * @return list<array<string, int|string>> the entries of one owner, without empty columns
 */
function entriesOf(FleetOwner $owner, int|string $id): array
{
    return FleetAssignment::query()
        ->where($owner->value, $id)
        ->orderBy('id')
        ->get(['subfleet_id', 'aircraft_id', 'group_id'])
        ->map(fn (FleetAssignment $entry): array => array_filter($entry->getAttributes()))
        ->all();
}

dataset('fleet owners', [
    'flight' => [FleetOwner::Flight, fn (): array => Flight::factory()->count(2)->create()->modelKeys()],
    'bundle' => [FleetOwner::Bundle, fn (): array => FlightBundle::factory()->count(2)->create()->modelKeys()],
]);

it('adds entries without duplicating existing ones', function (FleetOwner $owner, array $ids): void {
    $subfleet = Subfleet::factory()->create();
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $subfleet->id]);
    $group = FleetGroup::factory()->create();
    $selection = new FleetSelection([$subfleet->id], [$aircraft->id], [$group->id]);

    assignFleet($owner, $ids, new FleetSelection([$subfleet->id]), FleetAssignMode::Add);
    assignFleet($owner, $ids, $selection, FleetAssignMode::Add);
    assignFleet($owner, $ids, $selection, FleetAssignMode::Add);

    foreach ($ids as $id) {
        expect(entriesOf($owner, $id))->toEqual([
            ['subfleet_id' => $subfleet->id],
            ['aircraft_id' => $aircraft->id],
            ['group_id' => $group->id],
        ]);
    }
})->with('fleet owners');

it('removes only the selected entries', function (FleetOwner $owner, array $ids): void {
    [$first, $second] = Subfleet::factory()->count(2)->create();
    $aircraft = Aircraft::factory()->create(['subfleet_id' => $first->id]);
    $group = FleetGroup::factory()->create();
    $all = new FleetSelection([$first->id, $second->id], [$aircraft->id], [$group->id]);

    assignFleet($owner, $ids, $all, FleetAssignMode::Add);
    assignFleet(FleetOwner::Group, [$group->id], new FleetSelection([$first->id]), FleetAssignMode::Add);

    assignFleet($owner, [$ids[0]], new FleetSelection(), FleetAssignMode::Remove);
    expect(entriesOf($owner, $ids[0]))->toHaveCount(4);

    assignFleet($owner, [$ids[0]], new FleetSelection([$first->id], [], [$group->id]), FleetAssignMode::Remove);

    expect(entriesOf($owner, $ids[0]))->toEqual([['subfleet_id' => $second->id], ['aircraft_id' => $aircraft->id]])
        ->and(entriesOf($owner, $ids[1]))->toHaveCount(4)
        ->and(entriesOf(FleetOwner::Group, $group->id))->toEqual([['subfleet_id' => $first->id]]);
})->with('fleet owners');

it('replaces the whole list, and clears it when empty', function (FleetOwner $owner, array $ids): void {
    [$old, $new] = Subfleet::factory()->count(2)->create();
    $group = FleetGroup::factory()->create();

    assignFleet($owner, $ids, new FleetSelection([$old->id], [], [$group->id]), FleetAssignMode::Add);
    assignFleet($owner, [$ids[0]], new FleetSelection([$new->id]), FleetAssignMode::Replace);

    expect(entriesOf($owner, $ids[0]))->toEqual([['subfleet_id' => $new->id]])
        ->and(entriesOf($owner, $ids[1]))->toHaveCount(2);

    assignFleet($owner, [$ids[0]], new FleetSelection(), FleetAssignMode::Replace);

    expect(entriesOf($owner, $ids[0]))->toBe([])
        ->and(entriesOf($owner, $ids[1]))->toHaveCount(2);
})->with('fleet owners');

it('fills a group, and refuses to put a group in a group', function (): void {
    [$outer, $inner] = FleetGroup::factory()->count(2)->create();
    $subfleet = Subfleet::factory()->create();

    assignFleet(FleetOwner::Group, [$outer->id], new FleetSelection([$subfleet->id]), FleetAssignMode::Add);

    expect(fn () => assignFleet(FleetOwner::Group, [$outer->id], new FleetSelection(groupIds: [$inner->id]), FleetAssignMode::Replace))
        ->toThrow(InvalidArgumentException::class)
        ->and(entriesOf(FleetOwner::Group, $outer->id))->toEqual([['subfleet_id' => $subfleet->id]]);
});

it('accepts ids as the strings a form sends, repeated or not', function (): void {
    $flight = Flight::factory()->create();
    $subfleet = Subfleet::factory()->create();

    assignFleet(FleetOwner::Flight, [$flight->id, $flight->id], new FleetSelection([(string) $subfleet->id, $subfleet->id]), FleetAssignMode::Add);

    expect(entriesOf(FleetOwner::Flight, $flight->id))->toEqual([['subfleet_id' => $subfleet->id]]);
});

it('uses a bounded number of queries for 1000 flights', function (): void {
    $template = Flight::factory()->create()->getRawOriginal();
    $ids = array_map(fn (int $i): string => 'bulk'.$i, range(1, 1000));

    foreach (array_chunk($ids, 100) as $chunk) {
        DB::table('flights')->insert(array_map(fn (string $id): array => [...$template, 'id' => $id, 'flight_number' => (int) substr($id, 4)], $chunk));
    }

    $subfleets = Subfleet::factory()->count(2)->create()->modelKeys();
    $selection = new FleetSelection($subfleets);

    foreach ([[FleetAssignMode::Add, 2000, 5], [FleetAssignMode::Remove, 0, 3], [FleetAssignMode::Replace, 2000, 8]] as [$mode, $rows, $limit]) {
        DB::enableQueryLog();
        DB::flushQueryLog();
        assignFleet(FleetOwner::Flight, $ids, $selection, $mode);
        $queries = DB::getQueryLog();
        DB::disableQueryLog();

        expect(FleetAssignment::query()->count())->toBe($rows)
            ->and(count($queries))->toBeLessThanOrEqual($limit)
            // SQLite before 3.32 refuses more.
            ->and(max(array_map(fn (array $query): int => count($query['bindings']), $queries)))->toBeLessThanOrEqual(999);
    }
});

it('builds the entries a chunk at a time', function (): void {
    $peakBefore = null;

    DB::connection()->beforeExecuting(function (string $query) use (&$peakBefore): void {
        if (str_starts_with($query, 'insert')) {
            $peakBefore = memory_get_peak_usage();

            throw new RuntimeException('first insert');
        }
    });

    memory_reset_peak_usage();
    $start = memory_get_usage();

    // 200,000 entries, which take over 100 MB when built up front.
    expect(fn () => assignFleet(FleetOwner::Flight, range(1, 200), new FleetSelection(range(1, 1000)), FleetAssignMode::Add))
        ->toThrow(RuntimeException::class, 'first insert')
        ->and($peakBefore - $start)->toBeLessThan(5 * 1024 * 1024);
});
