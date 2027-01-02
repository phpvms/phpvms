<?php

declare(strict_types=1);

use App\Features\Fleet\Actions\ApplyFleetGroupSuggestion;
use App\Features\Fleet\Actions\AssignFleet;
use App\Features\Fleet\Data\FleetGroupSuggestion;
use App\Features\Fleet\Data\FleetSelection;
use App\Features\Fleet\Enums\FleetAssignMode;
use App\Features\Fleet\Enums\FleetOwner;
use App\Features\Fleet\Exceptions\FleetGroupChanged;
use App\Features\Fleet\Queries\SuggestFleetGroups;
use App\Filament\Forms\Components\FleetPicker;
use App\Filament\Resources\FleetGroups\Pages\ListFleetGroups;
use App\Models\Aircraft;
use App\Models\Airport;
use App\Models\FleetAssignment;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Subfleet;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Exceptions;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/**
 * @return Illuminate\Database\Eloquent\Collection<int, Flight>
 */
function flightsListing(FleetSelection $list, int $count = 3): Collection
{
    $flights = Flight::factory()->count($count)->create();
    app(AssignFleet::class)->handle(FleetOwner::Flight, $flights->modelKeys(), $list, FleetAssignMode::Replace);

    return $flights;
}

function twoSubfleets(): FleetSelection
{
    return new FleetSelection(Subfleet::factory()->count(2)->create()->modelKeys());
}

/**
 * @return Collection<int, FleetGroupSuggestion>
 */
function suggestions(): Collection
{
    return app(SuggestFleetGroups::class)->handle();
}

function groupHolding(FleetSelection $contents, string $name = 'Commuter'): FleetGroup
{
    $group = FleetGroup::factory()->create(['name' => $name]);
    app(AssignFleet::class)->handle(FleetOwner::Group, [$group->id], $contents, FleetAssignMode::Add);

    return $group;
}

/**
 * @return list<array<string, int|string|null>> every assignment and group, to compare before and after
 */
function storedFleet(): array
{
    return [
        ...FleetAssignment::query()->orderBy('id')->get()->map->getAttributes()->all(),
        ...FleetGroup::query()->orderBy('id')->get(['id', 'name'])->map->getAttributes()->all(),
    ];
}

function findGroups(): Testable
{
    test()->seed(RolesPermissionsSeeder::class);
    test()->actingAs(createAdminUser());
    Filament::setCurrentPanel('admin');
    Filament::setServingStatus();

    return Livewire::test(ListFleetGroups::class)->mountAction('find_groups');
}

/**
 * Ticks the suggestions named here, by signature.
 *
 * @param array<string, string|null> $names signature => name, null to leave the name alone
 */
function tick(Testable $page, array $names): Testable
{
    foreach ($page->get('mountedActions.0.data.suggestions') as $key => $row) {
        if (array_key_exists($row['signature'], $names)) {
            $page->set("mountedActions.0.data.suggestions.{$key}.selected", true);

            if ($names[$row['signature']] !== null) {
                $page->set("mountedActions.0.data.suggestions.{$key}.name", $names[$row['signature']]);
            }
        }
    }

    return $page;
}

it('suggests a list of two or more entries shared by three flights', function (): void {
    $subfleet = Subfleet::factory()->create();
    $aircraft = Aircraft::factory()->create();
    $mixed = new FleetSelection([$subfleet->id], [$aircraft->id]);
    $popular = twoSubfleets();

    flightsListing($mixed);
    flightsListing($popular, 4);
    flightsListing(twoSubfleets(), 2);
    flightsListing(new FleetSelection([$subfleet->id]));

    $found = suggestions();

    expect($found->pluck('signature')->all())->toBe([$popular->signature(), $mixed->signature()])
        ->and($found->pluck('flightCount')->all())->toBe([4, 3])
        ->and($found[1]->signature)->toBe("s{$subfleet->id}|a{$aircraft->id}")
        ->and($found[1]->contents)->toEqual($mixed)
        ->and($found[1]->existingGroupId)->toBeNull();
});

it('counts deleted targets but not deleted flights', function (): void {
    $list = twoSubfleets();
    flightsListing($list);
    Subfleet::query()->findOrFail($list->subfleetIds[0])->delete();

    $other = twoSubfleets();
    flightsListing($other)->first()->delete();

    expect(suggestions()->pluck('signature')->all())->toBe([$list->signature()]);
});

it('ignores near matches and flights that already use a group', function (): void {
    $list = twoSubfleets();
    $extra = Subfleet::factory()->create();
    flightsListing($list, 2);
    flightsListing(new FleetSelection([...$list->subfleetIds, $extra->id]), 1);
    flightsListing(new FleetSelection($list->subfleetIds, groupIds: [FleetGroup::factory()->create()->id]));

    expect(suggestions())->toBeEmpty();
});

it('offers an existing group with the same contents', function (): void {
    $list = twoSubfleets();
    $flights = flightsListing($list);
    groupHolding(new FleetSelection([...$list->subfleetIds, Subfleet::factory()->create()->id]), 'Larger');
    $group = groupHolding($list);

    expect(suggestions()->sole()->existingGroupId)->toBe($group->id);

    $page = findGroups()->assertMountedActionModalSee(__('filament.fleet_groups.find.existing'));
    expect(collect($page->get('mountedActions.0.data.suggestions'))->sole()['name'])->toBe('Commuter');

    tick($page, [$list->signature() => null])
        ->callMountedAction()
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect(FleetGroup::query()->count())->toBe(2)
        ->and($group->flights()->count())->toBe(3)
        ->and(FleetAssignment::query()->whereIn('flight_id', $flights->modelKeys())->count())->toBe(3);
});

it('converts nothing when the offered group changed after the scan', function (): void {
    $list = twoSubfleets();
    $other = twoSubfleets();
    flightsListing($list);
    flightsListing($other, 4);
    $group = groupHolding($list);

    $page = tick(findGroups(), [$list->signature() => null, $other->signature() => 'Regional']);
    $group->subfleets()->attach(Subfleet::factory()->create());
    $before = storedFleet();

    $page->callMountedAction()->assertNotified(__('filament.fleet_groups.find.group_changed'));
    expect(storedFleet())->toBe($before);

    FleetGroup::query()->whereKey($group->id)->delete();
    expect(fn (): int => app(ApplyFleetGroupSuggestion::class)->handle($list, '', $group->id))
        ->toThrow(FleetGroupChanged::class);
});

it('prefills the name only when all subfleets share a home airport', function (): void {
    $home = Airport::factory()->create(['name' => 'Springfield']);
    $based = fn (?string $hub): int => Subfleet::factory()->create(['hub_id' => $hub])->id;
    $shared = new FleetSelection([$based($home->id), $based($home->id)]);
    $split = new FleetSelection([$based($home->id), $based(Airport::factory()->create()->id)]);
    $partly = new FleetSelection([$based($home->id), $based(null)]);
    $none = new FleetSelection([$based(null), $based(null)]);
    $mixed = new FleetSelection([$based($home->id)], [Aircraft::factory()->create()->id]);

    foreach ([$shared, $split, $partly, $none, $mixed] as $list) {
        flightsListing($list);
    }

    expect(suggestions()->pluck('suggestedName', 'signature')->all())->toEqual([
        $shared->signature() => 'Springfield Fleet',
        $split->signature()  => null,
        $partly->signature() => null,
        $none->signature()   => null,
        $mixed->signature()  => null,
    ]);
});

it("keeps every flight's accepted aircraft identical", function (bool $existing): void {
    updateSetting('operations.restrict_aircraft_to_rank', false);
    updateSetting('operations.restrict_aircraft_to_typerating', false);
    updateSetting('operations.only_aircraft_at_dpt_airport', false);

    $subfleets = Subfleet::factory()->count(3)->create();
    $subfleets->each(fn (Subfleet $subfleet) => Aircraft::factory()->count(2)->create(['subfleet_id' => $subfleet->id]));

    $single = $subfleets[2]->aircraft()->first();
    $deleted = Aircraft::factory()->create(['subfleet_id' => $subfleets[2]->id]);
    $list = new FleetSelection([$subfleets[0]->id, $subfleets[1]->id], [$single->id, $deleted->id]);

    $flights = flightsListing($list);
    $bystander = flightsListing(new FleetSelection([$subfleets[0]->id]), 1)->first();
    $subfleets[1]->delete();
    $deleted->delete();

    $user = User::factory()->create();
    $accepted = fn (): array => $flights->concat([$bystander])
        ->mapWithKeys(fn (Flight $flight): array => [
            $flight->id => Aircraft::query()->allowedFor($user, $flight->fresh())->orderBy('id')->pluck('id')->all(),
        ])
        ->all();

    $before = $accepted();
    $groupId = $existing ? groupHolding($list)->id : null;

    expect($before[$flights[0]->id])->toHaveCount(3)
        ->and(app(ApplyFleetGroupSuggestion::class)->handle($list, 'Regional', $groupId))->toBe(3)
        ->and($accepted())->toBe($before);

    // Restoring a member later opens it again, as it would have before.
    $subfleets[1]->restore();
    expect($accepted()[$flights[0]->id])->toHaveCount(5);
})->with(['new group' => false, 'existing group' => true]);

it('leaves alone a flight edited after the scan', function (): void {
    $list = twoSubfleets();
    $flights = flightsListing($list, 4);
    $extra = Subfleet::factory()->create();

    $suggestion = suggestions()->sole();
    $flights[0]->subfleets()->attach($extra);
    $flights[1]->delete();

    expect(app(ApplyFleetGroupSuggestion::class)->handle($suggestion->contents, 'Regional', null))->toBe(2);

    $group = FleetGroup::query()->sole();
    expect($group->flights()->pluck('flights.id')->sort()->values()->all())
        ->toBe($flights->slice(2)->pluck('id')->sort()->values()->all())
        ->and($flights[0]->subfleets()->count())->toBe(3)
        ->and(FleetAssignment::query()->where('flight_id', $flights[1]->id)->whereNotNull('subfleet_id')->count())->toBe(2);
});

it('creates no group when no flight matches any more', function (): void {
    $list = twoSubfleets();
    flightsListing($list)->each(fn (Flight $flight) => $flight->subfleets()->detach($list->subfleetIds[0]));

    expect(app(ApplyFleetGroupSuggestion::class)->handle($list, 'Regional', null))->toBe(0)
        ->and(app(ApplyFleetGroupSuggestion::class)->handle(new FleetSelection(), 'Regional', null))->toBe(0)
        ->and(FleetGroup::query()->count())->toBe(0);
});

it('reports how many flights were converted and how many changed meanwhile', function (): void {
    $list = twoSubfleets();
    $flights = flightsListing($list, 4);

    $page = tick(findGroups(), [$list->signature() => '  Regional ']);
    $flights[0]->subfleets()->attach(Subfleet::factory()->create());

    $page->callMountedAction()
        ->assertHasNoFormErrors()
        ->assertNotified(Notification::make()
            ->title('3 flights now use a fleet group.')
            ->body('1 flight was edited or deleted in the meantime, so it was left alone.')
            ->success());

    expect(FleetGroup::query()->sole()->name)->toBe('Regional');
});

it('changes nothing when creation fails part way', function (): void {
    $first = twoSubfleets();
    $second = twoSubfleets();
    flightsListing($first, 4);
    flightsListing($second);

    $page = tick(findGroups(), [$first->signature() => 'Regional', $second->signature() => 'Commuter']);
    $before = storedFleet();

    // Someone takes the second name once the form is validated and the first group exists.
    FleetGroup::created(function (FleetGroup $group): void {
        if ($group->name === 'Regional') {
            DB::table('fleet_groups')->insert(['name' => 'Commuter']);
        }
    });

    $page->callMountedAction()
        ->assertNotified(__('filament.fleet_groups.find.name_taken'))
        ->assertActionMounted('find_groups');

    expect(storedFleet())->toBe($before);
});

it('scans with a fixed number of queries', function (): void {
    $home = Airport::factory()->create();
    $fill = function (int $lists) use ($home): void {
        for ($i = 0; $i < $lists; $i++) {
            $list = new FleetSelection(
                Subfleet::factory()->count(2)->create(['hub_id' => $home->id])->modelKeys(),
                $i % 2 === 0 ? [] : [Aircraft::factory()->create()->id],
            );
            flightsListing($list);
            groupHolding($list, "Group {$list->signature()}");
        }
    };
    $count = function (callable $scan): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        $scan();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $fill(2);
    findGroups();
    $open = fn (): Testable => Livewire::test(ListFleetGroups::class)->mountAction('find_groups');
    $scan = $count(suggestions(...));
    $modal = $count($open);
    $fill(5);

    expect($scan)->toBeLessThanOrEqual(4)
        ->and($count(suggestions(...)))->toBe($scan)
        ->and($count($open))->toBe($modal);
});

it('changes nothing until the admin confirms', function (): void {
    $list = twoSubfleets();
    flightsListing($list);
    $before = storedFleet();

    $page = findGroups()
        ->assertMountedActionModalSee(Subfleet::query()->find($list->subfleetIds[0])->name);

    expect(collect($page->get('mountedActions.0.data.suggestions'))->pluck('selected')->all())->toBe([false])
        ->and(storedFleet())->toBe($before);

    // Nothing is ticked.
    $page->callMountedAction()->assertHasFormErrors(['suggestions']);

    expect(storedFleet())->toBe($before);
});

it('says so when there is nothing to suggest', function (): void {
    findGroups()->assertMountedActionModalSee(__('filament.fleet_groups.find.empty'));
});

it('marks deleted members', function (): void {
    $gone = Subfleet::factory()->create(['name' => 'Retired']);
    $orphan = Aircraft::factory()->create(['registration' => 'N0RPHAN']);
    flightsListing(new FleetSelection([$gone->id], [$orphan->id]));
    $gone->delete();
    $orphan->subfleet->delete();

    findGroups()
        ->assertMountedActionModalSee(__('filament.fleet_groups.find.member_deleted', ['name' => 'Retired']))
        ->assertMountedActionModalSee(__('filament.fleet_groups.find.subfleet_deleted', ['name' => FleetPicker::aircraftLabel($orphan->fresh())]));
});

it('shows the fifty suggestions with the most flights', function (): void {
    $pairs = Subfleet::factory()->count(12)->create()->modelKeys();
    $lists = collect($pairs)->crossJoin($pairs)->filter(fn (array $pair): bool => $pair[0] < $pair[1])->take(52)->values();
    $flights = Flight::factory()->count(4)->create();
    $rows = Flight::factory()->count(52 * 3)->create()->chunk(3)->values();

    foreach ($lists as $i => $pair) {
        app(AssignFleet::class)->handle(FleetOwner::Flight, $rows[$i]->modelKeys(), new FleetSelection($pair), FleetAssignMode::Replace);
    }
    $top = new FleetSelection($lists->last());
    app(AssignFleet::class)->handle(FleetOwner::Flight, $flights->modelKeys(), $top, FleetAssignMode::Replace);

    $page = findGroups()->assertMountedActionModalSee(trans_choice('filament.fleet_groups.find.more', 2));
    $shown = collect($page->get('mountedActions.0.data.suggestions'));

    expect($shown)->toHaveCount(50)
        ->and($shown->first()['signature'])->toBe($top->signature());
});

it('checks the names of ticked rows only', function (): void {
    FleetGroup::factory()->create(['name' => 'Taken name']);
    $first = twoSubfleets();
    $second = twoSubfleets();
    $third = twoSubfleets();
    flightsListing($first, 5);
    flightsListing($second, 4);
    flightsListing($third);
    $before = storedFleet();

    $submit = function (array $names): Testable {
        $page = tick(findGroups(), $names);
        $key = collect($page->get('mountedActions.0.data.suggestions'))->search(fn (array $row): bool => $row['selected']);

        return $page->callMountedAction()->assertHasFormErrors(["suggestions.{$key}.name"]);
    };

    $submit([$first->signature() => '']);
    $submit([$first->signature() => ' tAKEN  name ']);
    $submit([$first->signature() => 'Regional jets', $second->signature() => 'rEGIONAL  jets ']);
    expect(storedFleet())->toBe($before);

    // An unticked row may have any name.
    $page = tick(findGroups(), [$first->signature() => 'Regional  jets']);
    $unticked = collect($page->get('mountedActions.0.data.suggestions'))->search(fn (array $row): bool => $row['signature'] === $second->signature());
    $page->set("mountedActions.0.data.suggestions.{$unticked}.name", 'Regional jets')
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect(FleetGroup::query()->orderBy('name')->pluck('name')->all())->toBe(['Regional jets', 'Taken name']);
});

it('ignores what the browser changes besides ticks and names', function (): void {
    $list = twoSubfleets();
    flightsListing($list);
    $single = new FleetSelection([Subfleet::factory()->create()->id]);
    flightsListing($single);

    $page = tick(findGroups(), [$list->signature() => 'Regional']);
    $key = array_key_first($page->get('mountedActions.0.data.suggestions'));
    $before = storedFleet();

    // A list that was never suggested.
    $page->set("mountedActions.0.data.suggestions.{$key}.signature", $single->signature())
        ->callMountedAction();
    expect(storedFleet())->toBe($before);

    expect(fn (): Testable => findGroups()->set('groupSuggestions', []))
        ->toThrow(CannotUpdateLockedPropertyException::class);

    // A group id of the browser's own choosing.
    $other = FleetGroup::factory()->create();
    tick($page = findGroups(), [$list->signature() => 'Regional']);
    $key = array_key_first($page->get('mountedActions.0.data.suggestions'));
    $page->set("mountedActions.0.data.suggestions.{$key}.groupId", $other->id)
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect($other->flights()->count())->toBe(0)
        ->and(FleetGroup::query()->where('name', 'Regional')->sole()->flights()->count())->toBe(3);
});

it('needs permission to edit both fleet groups and flights', function (array $permissions, bool $allowed): void {
    $this->seed(RolesPermissionsSeeder::class);
    $user = User::factory()->create();
    $user->givePermissionTo('view:dashboard', 'view:fleet-group', ...$permissions);
    $this->actingAs($user->fresh());
    Filament::setCurrentPanel('admin');
    Filament::setServingStatus();

    $page = Livewire::test(ListFleetGroups::class);

    $allowed
        ? $page->assertActionVisible('find_groups')
        : $page->assertActionHidden('find_groups');
})->with([
    'groups only'  => [['edit:fleet-group'], false],
    'flights only' => [['view:flight', 'edit:flight'], false],
    'both'         => [['edit:fleet-group', 'view:flight', 'edit:flight'], true],
]);

it('lets a row without a name be unticked after an error', function (): void {
    $first = twoSubfleets();
    $second = twoSubfleets();
    flightsListing($first, 4);
    flightsListing($second);

    $page = tick(findGroups(), [$first->signature() => 'Regional', $second->signature() => null]);
    $blank = collect($page->get('mountedActions.0.data.suggestions'))->search(fn (array $row): bool => $row['signature'] === $second->signature());

    $page->callMountedAction()->assertHasFormErrors(["suggestions.{$blank}.name" => 'required']);

    // The browser would refuse to submit an empty field that has this attribute.
    preg_match_all('/<input[^>]*\.name"[^>]*>/', $page->getMountedActionModalHtml(), $inputs);
    expect($inputs[0])->toHaveCount(2)
        ->and(implode('', $inputs[0]))->not->toMatch('/\srequired[\s=>]/');

    $page->set("mountedActions.0.data.suggestions.{$blank}.selected", false)
        ->callMountedAction()
        ->assertHasNoFormErrors();

    expect(FleetGroup::query()->pluck('name')->all())->toBe(['Regional']);
});

it('asks to try again when the database stays busy', function (string $error, bool $busy): void {
    $list = twoSubfleets();
    flightsListing($list);
    $page = tick(findGroups(), [$list->signature() => 'Regional']);
    $before = storedFleet();

    FleetGroup::created(fn (): never => throw new RuntimeException($error));

    $busy
        ? $page->callMountedAction()
            ->assertNotified(__('filament.fleet_groups.find.busy'))
            ->assertActionMounted('find_groups')
        : expect(fn (): Testable => $page->callMountedAction())->toThrow(RuntimeException::class, $error);

    expect(storedFleet())->toBe($before);
})->with([
    'deadlock'      => ['Deadlock found when trying to get lock', true],
    'lock timeout'  => ['Lock wait timeout exceeded; try restarting transaction', true],
    'anything else' => ['Disk full', false],
]);

it('handles the original database error, whose code is a string', function (string $code, string $message): void {
    $list = twoSubfleets();
    flightsListing($list);
    $page = tick(findGroups(), [$list->signature() => 'Regional']);
    $before = storedFleet();

    // The test's own transaction makes Laravel wrap these errors. On a real
    // site the transaction is the outermost one and rethrows them as they are.
    $cause = new class($message, $code) extends PDOException
    {
        public function __construct(string $message, string $code)
        {
            parent::__construct($message);
            $this->code = $code;
        }
    };
    $error = new QueryException('testing', 'select 1', [], $cause);
    expect($error->getCode())->toBe($code);

    $database = Mockery::mock(DB::getFacadeRoot());
    $database->shouldReceive('transaction')->once()->andThrow($error);
    DB::swap($database);
    Exceptions::fake();

    $page->callMountedAction()
        ->assertNotified(__('filament.fleet_groups.find.busy'))
        ->assertActionMounted('find_groups');

    Exceptions::assertReported(fn (QueryException $reported): bool => $reported === $error);
    expect(storedFleet())->toBe($before);
})->with([
    'MySQL deadlock'     => ['40001', 'Deadlock found when trying to get lock; try restarting transaction'],
    'MySQL lock timeout' => ['HY000', 'Lock wait timeout exceeded; try restarting transaction'],
    'SQLite locked'      => ['HY000', 'database is locked'],
]);

it('looks up names only for the suggestions it shows', function (): void {
    $lists = collect(range(1, 52))->map(fn (): FleetSelection => twoSubfleets());
    $rows = Flight::factory()->count(52 * 3)->create()->chunk(3)->values();
    $lists->each(fn (FleetSelection $list, int $i) => app(AssignFleet::class)
        ->handle(FleetOwner::Flight, $rows[$i]->modelKeys(), $list, FleetAssignMode::Replace));
    $loaded = [];
    Subfleet::retrieved(function (Subfleet $subfleet) use (&$loaded): void {
        $loaded[$subfleet->id] = true;
    });

    findGroups();

    expect($loaded)->toHaveCount(100);
});

it('checks any number of names with the same queries', function (): void {
    $lists = collect(range(1, 6))->map(fn (): FleetSelection => twoSubfleets());
    $lists->each(fn (FleetSelection $list): Collection => flightsListing($list));

    // One repeated name keeps the form from being applied.
    $count = function (int $ticked) use ($lists): int {
        $page = tick(findGroups(), $lists->take($ticked)->mapWithKeys(fn (FleetSelection $list): array => [$list->signature() => 'Same'])->all());
        DB::flushQueryLog();
        DB::enableQueryLog();
        $page->callMountedAction()->assertHasFormErrors();
        DB::disableQueryLog();

        return collect(DB::getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'name') && str_contains($query['query'], 'fleet_groups'))->count();
    };

    expect($count(2))->toBe(1)
        ->and($count(6))->toBe(1);
});

it('writes nothing for an admin without permission', function (): void {
    $list = twoSubfleets();
    flightsListing($list);
    $this->seed(RolesPermissionsSeeder::class);
    $user = User::factory()->create();
    $user->givePermissionTo('view:dashboard', 'view:fleet-group', 'edit:fleet-group', 'edit:flight');
    $this->actingAs($user->fresh());
    Filament::setCurrentPanel('admin');
    Filament::setServingStatus();

    $open = tick(Livewire::test(ListFleetGroups::class)->mountAction('find_groups'), [$list->signature() => 'Regional']);
    $before = storedFleet();

    // Loses the permission with the window open, then tries from scratch.
    $user->revokePermissionTo('edit:flight');
    $this->actingAs($user->fresh());

    $open->call('callMountedAction');
    Livewire::test(ListFleetGroups::class)
        ->call('mountAction', 'find_groups')
        ->assertSet('mountedActions', [])
        ->assertSet('groupSuggestions', [])
        ->call('callMountedAction');

    expect(storedFleet())->toBe($before);
});

it('falls back to the bundle before and after when every member is deleted', function (): void {
    $list = twoSubfleets();
    $flights = flightsListing($list);
    $ofBundle = Aircraft::factory()->create();
    Aircraft::factory()->create();
    Aircraft::factory()->create(['subfleet_id' => $list->subfleetIds[0]]);
    $bundle = FlightBundle::factory()->create();
    $bundle->subfleets()->attach($ofBundle->subfleet_id);
    $flights->each(fn (Flight $flight) => $flight->update(['bundle_id' => $bundle->id]));
    Subfleet::query()->whereKey($list->subfleetIds)->get()->each->delete();

    $user = User::factory()->create();
    $accepted = fn (): array => $flights
        ->map(fn (Flight $flight): array => Aircraft::query()->allowedFor($user, $flight->fresh())->pluck('id')->all())
        ->all();

    expect($accepted())->toBe([[$ofBundle->id], [$ofBundle->id], [$ofBundle->id]])
        ->and(app(ApplyFleetGroupSuggestion::class)->handle($list, 'Regional', null))->toBe(3)
        ->and(FleetGroup::query()->sole()->flights()->count())->toBe(3)
        ->and($accepted())->toBe([[$ofBundle->id], [$ofBundle->id], [$ofBundle->id]]);
});
