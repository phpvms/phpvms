<?php

declare(strict_types=1);

use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\Pages\ListRoles;
use App\Filament\Resources\Roles\RelationManagers\UsersRelationManager;
use App\Models\Role;
use App\Models\User;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Filament\Actions\Testing\TestAction;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    Role::firstOrCreate(['name' => Role::superAdminName(), 'guard_name' => 'web']);
    $this->artisan('permission:sync');

    $this->role = Role::factory()->create(['name' => 'simcharts', 'guard_name' => 'web']);
});

function roleUsersTable(Role $role): Testable
{
    return Livewire::test(UsersRelationManager::class, [
        'ownerRecord' => $role,
        'pageClass'   => EditRole::class,
    ]);
}

it('lists only the users holding the role, with their count on the tab', function (): void {
    $this->actingAs(createAdminUser());
    $members = User::factory()->count(2)->create()->each->assignRole($this->role);
    $outsider = User::factory()->create();

    roleUsersTable($this->role)
        ->assertCanSeeTableRecords($members)
        ->assertCanNotSeeTableRecords([$outsider]);

    $page = Livewire::test(EditRole::class, ['record' => $this->role->id])->assertSuccessful();

    expect(invade($page->instance())->getTabComponents()['users']->getBadge())->toBe('2');
});

it('lets a super admin add several users at once', function (): void {
    $this->actingAs(createAdminUser());
    $users = User::factory()->count(2)->create();

    roleUsersTable($this->role)
        ->callAction(TestAction::make(AttachAction::class)->table(), ['recordId' => $users->modelKeys()])
        ->assertHasNoFormErrors()
        ->assertCanSeeTableRecords($users);

    expect($users->every(fn (User $user): bool => $user->fresh()->hasRole('simcharts')))->toBeTrue();
});

it('lets a super admin remove users without touching their other roles', function (): void {
    $this->actingAs(createAdminUser());
    $other = Role::factory()->create(['name' => 'other', 'guard_name' => 'web']);
    $users = User::factory()->count(3)->create()->each->assignRole($this->role, $other);

    roleUsersTable($this->role)
        ->callAction(TestAction::make(DetachAction::class)->table($users[0]))
        ->selectTableRecords([$users[1]->id, $users[2]->id])
        ->callAction(TestAction::make(DetachBulkAction::class)->table()->bulk());

    expect($this->role->users()->count())->toBe(0)
        ->and($other->users()->count())->toBe(3);
});

it('does not let other staff change who holds the role', function (): void {
    $staff = User::factory()->create();
    $staff->givePermissionTo('view:role', 'edit:role', 'view:user', 'edit:user');
    $this->actingAs($staff);
    $member = User::factory()->create()->assignRole($this->role);

    roleUsersTable($this->role)
        ->assertCanSeeTableRecords([$member])
        ->assertActionHidden(TestAction::make(AttachAction::class)->table())
        ->assertActionHidden(TestAction::make(DetachAction::class)->table($member))
        ->assertActionHidden(TestAction::make(DetachBulkAction::class)->table()->bulk());
});

it('does not let super admins remove themselves from the super admin role', function (): void {
    $admin = createAdminUser();
    $otherAdmin = createAdminUser();
    $this->actingAs($admin);
    $superRole = Role::where('name', Role::superAdminName())->firstOrFail();

    roleUsersTable($superRole)
        ->assertActionHidden(TestAction::make(DetachAction::class)->table($admin))
        ->assertActionVisible(TestAction::make(DetachAction::class)->table($otherAdmin))
        ->selectTableRecords([$admin->id, $otherAdmin->id])
        ->callAction(TestAction::make(DetachBulkAction::class)->table()->bulk());

    expect($superRole->users()->pluck('users.id')->all())->toBe([$admin->id]);
});

it('counts the users of each role in the roles list', function (): void {
    $this->actingAs(createAdminUser());
    User::factory()->count(2)->create()->each->assignRole($this->role);

    Livewire::test(ListRoles::class)
        ->assertTableColumnStateSet('users_count', 2, $this->role);
});
