<?php

declare(strict_types=1);

use App\Features\Setup\Support\CoreSeeds;
use App\Filament\Resources\FleetGroups\FleetGroupResource;
use App\Filament\Resources\FleetGroups\Pages\CreateFleetGroup;
use App\Filament\Resources\FleetGroups\Pages\EditFleetGroup;
use App\Filament\Resources\FleetGroups\Pages\ListFleetGroups;
use App\Filament\Resources\FleetGroups\RelationManagers\AircraftRelationManager;
use App\Filament\Resources\FleetGroups\RelationManagers\BundlesRelationManager;
use App\Filament\Resources\FleetGroups\RelationManagers\FlightsRelationManager;
use App\Filament\Resources\FleetGroups\RelationManagers\SubfleetsRelationManager;
use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Filament\Resources\Subfleets\Pages\ListSubfleets;
use App\Filament\Resources\Subfleets\RelationManagers\AircraftRelationManager as SubfleetAircraftRelationManager;
use App\Models\Aircraft;
use App\Models\FleetGroup;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Permission;
use App\Models\Subfleet;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\NotificationMailbox;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
    Filament::setCurrentPanel('admin');
    Filament::setServingStatus();
});

function groupManager(string $manager, FleetGroup $group): Testable
{
    return Livewire::test($manager, ['ownerRecord' => $group, 'pageClass' => EditFleetGroup::class]);
}

function emptyGroupWarning(string $groups): string
{
    return __('filament.fleet_groups.leaves_empty', ['groups' => $groups]);
}

it("manages a group's subfleets and aircraft", function (): void {
    $subfleet = Subfleet::factory()->create(['airline_id' => null]);
    $aircraft = Aircraft::factory()->create();

    Livewire::test(CreateFleetGroup::class)
        ->fillForm(['name' => 'Commuter', 'description' => 'Short hops'])
        ->call('create')
        ->assertHasNoFormErrors();

    $group = FleetGroup::query()->sole();
    expect($group->only(['name', 'description']))->toBe(['name' => 'Commuter', 'description' => 'Short hops']);

    groupManager(SubfleetsRelationManager::class, $group)
        ->callAction(TestAction::make('attach')->table(), ['recordId' => [$subfleet->id]])
        ->assertHasNoFormErrors()
        ->assertCanSeeTableRecords([$subfleet]);
    groupManager(AircraftRelationManager::class, $group)
        ->callAction(TestAction::make('attach')->table(), ['recordId' => [$aircraft->id]])
        ->assertHasNoFormErrors()
        ->assertCanSeeTableRecords([$aircraft]);

    expect($group->subfleets()->pluck('subfleets.id')->all())->toBe([$subfleet->id])
        ->and($group->aircraft()->pluck('aircraft.id')->all())->toBe([$aircraft->id]);

    groupManager(SubfleetsRelationManager::class, $group)
        ->callAction(TestAction::make('detach')->table($subfleet));
    groupManager(AircraftRelationManager::class, $group)
        ->selectTableRecords([$aircraft->id])
        ->callAction(TestAction::make('detach')->table()->bulk());

    expect($group->subfleets()->count())->toBe(0)
        ->and($group->aircraft()->count())->toBe(0);
});

it('rejects a name that differs only by case or spaces', function (string $existing, string $name): void {
    $group = FleetGroup::factory()->create(['name' => $existing]);

    Livewire::test(CreateFleetGroup::class)
        ->fillForm(['name' => $name])
        ->call('create')
        ->assertHasFormErrors(['name']);

    $other = FleetGroup::factory()->create(['name' => 'Other']);
    Livewire::test(EditFleetGroup::class, ['record' => $other->id])
        ->fillForm(['name' => $name])
        ->call('save')
        ->assertHasFormErrors(['name']);

    // A group does not clash with itself, and its name is stored without extra spaces.
    Livewire::test(EditFleetGroup::class, ['record' => $group->id])
        ->fillForm(['name' => $name])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($group->fresh()->name)->toBe(Str::squish($name));
})->with([
    'same'     => ['Commuter', 'Commuter'],
    'case'     => ['Commuter', 'cOMMUTER'],
    'spaces'   => ['Commuter', '  Commuter '],
    'inside'   => ['Regional Fleet X', "Regional  fleet \u{A0} X"],
    'accented' => ['Été', 'éTÉ'],
]);

it('hides deletion for a group in use and shows what uses it', function (string $user, bool $deleted): void {
    $free = FleetGroup::factory()->create(['name' => 'Free']);
    $used = FleetGroup::factory()->create(['name' => 'Used']);

    $owner = $user === 'flight' ? Flight::factory()->create() : FlightBundle::factory()->create(['name' => 'Summer']);
    $owner->fleetGroups()->attach($used);

    if ($deleted) {
        $owner->delete();
    }

    Livewire::test(EditFleetGroup::class, ['record' => $used->id])
        ->assertActionDoesNotExist(TestAction::make('delete')->schemaComponent(schema: 'saveBar'))
        ->assertSee(__('filament.fleet_groups.in_use'));
    Livewire::test(EditFleetGroup::class, ['record' => $free->id])
        ->assertActionVisible(TestAction::make('delete')->schemaComponent(schema: 'saveBar'))
        ->assertDontSee(__('filament.fleet_groups.in_use'));

    $manager = groupManager($user === 'flight' ? FlightsRelationManager::class : BundlesRelationManager::class, $used)
        ->assertCanSeeTableRecords([$owner])
        ->assertSee($user === 'flight' ? $owner->ident : 'Summer');
    $deleted
        ? $manager->assertSee(__('filament.fleet_groups.deleted'))
        : $manager->assertDontSee(__('filament.fleet_groups.deleted'));

    Livewire::test(ListFleetGroups::class)
        ->assertTableColumnStateSet($user === 'flight' ? 'flights_count' : 'bundles_count', 1, $used)
        ->assertActionHidden(TestAction::make('delete')->table($used))
        ->assertActionVisible(TestAction::make('delete')->table($free))
        ->selectTableRecords([$used->id, $free->id])
        ->callAction(TestAction::make('delete')->table()->bulk());

    app(NotificationMailbox::class)->flush();
    $notifications = new Notifications();
    $notifications->mount();
    $notifications->pullNotifications();

    expect($notifications->notifications->first()->getBody())->toContain(__('filament.fleet_groups.in_use_skipped'));

    expect($used->fresh())->not->toBeNull()
        ->and($free->fresh())->toBeNull();
})->with(['flight', 'bundle'])->with(['live' => false, 'deleted' => true]);

it('warns before removing the last live member of a group in use', function (): void {
    $group = FleetGroup::factory()->create(['name' => 'Commuter']);
    [$first, $second] = Subfleet::factory()->count(2)->create();
    $group->subfleets()->attach([$first->id, $second->id]);
    $warning = emptyGroupWarning('Commuter');

    $detach = fn (Subfleet $subfleet): Testable => groupManager(SubfleetsRelationManager::class, $group)
        ->mountAction(TestAction::make('detach')->table($subfleet));
    $detachBoth = fn (): Testable => groupManager(SubfleetsRelationManager::class, $group)
        ->selectTableRecords([$first->id, $second->id])
        ->mountAction(TestAction::make('detach')->table()->bulk());

    // Nothing uses the group yet.
    $detachBoth()->assertMountedActionModalDontSee($warning);

    Flight::factory()->create()->fleetGroups()->attach($group);

    $detach($first)->assertMountedActionModalDontSee($warning);
    $detachBoth()->assertMountedActionModalSee($warning);

    // What is left behind no longer counts once it is deleted.
    $second->delete();
    $detach($first)->assertMountedActionModalSee($warning)
        ->callMountedAction();

    expect($group->subfleets()->count())->toBe(0);
});

it('counts an aircraft as live only while its subfleet is', function (): void {
    $group = FleetGroup::factory()->create(['name' => 'Commuter']);
    FlightBundle::factory()->create()->fleetGroups()->attach($group);
    [$first, $second] = Aircraft::factory()->count(2)->create();
    $group->aircraft()->attach([$first->id, $second->id]);
    $warning = emptyGroupWarning('Commuter');

    $detach = fn (Aircraft $aircraft): Testable => groupManager(AircraftRelationManager::class, $group)
        ->mountAction(TestAction::make('detach')->table($aircraft));

    $detach($first)->assertMountedActionModalDontSee($warning);

    $second->subfleet->delete();

    $detach($first)->assertMountedActionModalSee($warning);
    $detach($second)->assertMountedActionModalDontSee($warning);

    // Nothing live is left to lose.
    $group->aircraft()->detach($first);
    $detach($second)->assertMountedActionModalDontSee($warning);
});

it('adds selected subfleets and aircraft to groups, and removes them', function (string $kind): void {
    $subfleet = Subfleet::factory()->create();
    $records = $kind === 'subfleets'
        ? Subfleet::factory()->count(2)->create()
        : Aircraft::factory()->count(2)->create(['subfleet_id' => $subfleet->id]);
    [$commuter, $spare, $other] = collect(['Commuter', 'Spare', 'Other'])->map(fn (string $name): FleetGroup => FleetGroup::factory()->create(['name' => $name]));
    Flight::factory()->create()->fleetGroups()->attach($commuter);

    $table = fn (): Testable => ($kind === 'subfleets'
        ? Livewire::test(ListSubfleets::class)
        : Livewire::test(SubfleetAircraftRelationManager::class, ['ownerRecord' => $subfleet, 'pageClass' => EditSubfleet::class]))
        ->selectTableRecords($records->modelKeys());
    $members = fn (FleetGroup $group): int => $group->{$kind}()->count();

    $table()
        ->callAction(TestAction::make('add_to_group')->table()->bulk(), ['group_ids' => [$commuter->id, $spare->id]])
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect([$members($commuter), $members($spare), $members($other)])->toBe([2, 2, 0]);

    // A group none of them is in is not on offer.
    $table()
        ->callAction(TestAction::make('remove_from_group')->table()->bulk(), ['group_ids' => [$other->id]])
        ->assertHasFormErrors(['group_ids.0']);

    $table()
        ->mountAction(TestAction::make('remove_from_group')->table()->bulk())
        ->assertMountedActionModalDontSee(emptyGroupWarning('Commuter'))
        ->fillForm(['group_ids' => [$spare->id]])
        ->assertMountedActionModalDontSee(emptyGroupWarning('Spare'))
        ->fillForm(['group_ids' => [$spare->id, $commuter->id]])
        ->assertMountedActionModalSee(emptyGroupWarning('Commuter'))
        ->callMountedAction()
        ->assertHasNoFormErrors()
        ->assertNotified();

    expect([$members($commuter), $members($spare)])->toBe([0, 0])
        ->and(FleetGroup::query()->count())->toBe(3);
})->with(['subfleets', 'aircraft']);

it('requires the fleet-group edit permission', function (): void {
    $group = FleetGroup::factory()->create();
    $subfleet = Subfleet::factory()->create();
    $user = User::factory()->create();
    $user->givePermissionTo('view:dashboard', 'view:subfleet', 'edit:subfleet', 'view:aircraft', 'edit:aircraft', 'view:fleet-group');
    $this->actingAs($user->fresh());

    $tables = fn (): array => [
        Livewire::test(ListSubfleets::class),
        Livewire::test(SubfleetAircraftRelationManager::class, ['ownerRecord' => $subfleet, 'pageClass' => EditSubfleet::class]),
    ];

    Livewire::test(ListFleetGroups::class)->assertOk();
    Livewire::test(CreateFleetGroup::class)->assertForbidden();
    Livewire::test(EditFleetGroup::class, ['record' => $group->id])->assertForbidden();

    foreach ($tables() as $table) {
        $table->assertActionHidden(TestAction::make('add_to_group')->table()->bulk())
            ->assertActionHidden(TestAction::make('remove_from_group')->table()->bulk());
    }

    $user->givePermissionTo('edit:fleet-group');
    $this->actingAs($user->fresh());

    Livewire::test(EditFleetGroup::class, ['record' => $group->id])->assertOk();

    foreach ($tables() as $table) {
        $table->assertActionVisible(TestAction::make('add_to_group')->table()->bulk())
            ->assertActionVisible(TestAction::make('remove_from_group')->table()->bulk());
    }
});

it('creates the permissions when an existing install upgrades', function (): void {
    $names = ['view:fleet-group', 'edit:fleet-group', 'delete:fleet-group'];
    Permission::query()->whereIn('name', $names)->delete();

    app(CoreSeeds::class)->sync();

    expect(Permission::query()->whereIn('name', $names)->count())->toBe(3);
});

it('lists groups with the same number of queries however many there are', function (): void {
    $fill = function (int $count): void {
        FleetGroup::factory()->count($count)->create()->each(function (FleetGroup $group): void {
            $group->subfleets()->attach(Subfleet::factory()->create());
            Flight::factory()->create()->fleetGroups()->attach($group);
        });
    };
    $queries = function (): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        Livewire::test(ListFleetGroups::class)->assertOk();
        DB::disableQueryLog();

        return count(DB::getQueryLog());
    };

    $fill(2);
    $queries();
    $few = $queries();
    $fill(6);

    expect($queries())->toBe($few);
});

it('sits after the subfleets and names the group in its breadcrumbs', function (): void {
    $group = FleetGroup::factory()->create(['name' => 'Commuter']);

    $crumbs = Livewire::test(EditFleetGroup::class, ['record' => $group->id])->instance()->getBreadcrumbs();

    expect(array_values($crumbs))->toBe(['Fleet', 'Fleet Groups', 'Commuter'])
        ->and(array_keys(FleetGroupResource::getRelations()))->toHaveCount(4);

    $labels = collect(filament()->getNavigation())
        ->first(fn ($navigation): bool => $navigation->getLabel() === 'Fleet')
        ->getItems();

    expect(collect($labels)->map(fn ($item): string => $item->getLabel())->values()->take(2)->all())->toBe(['Fleet', 'Fleet Groups']);
});
