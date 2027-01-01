<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Models\Role;
use App\Models\User;
use App\Notifications\Messages\StaffMessage;
use App\Services\PermissionRegistry;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

const STAFF_MAIL = ['subject' => 'Crew meeting', 'body' => '<p>Hello</p>'];

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    Notification::fake();
});

it('emails one pilot from their row and from their edit page', function (): void {
    $this->actingAs(createAdminUser());
    $pilot = User::factory()->create(['opt_in' => false]);

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('emailPilot')->table($pilot), STAFF_MAIL)
        ->assertHasNoFormErrors()
        ->assertNotified(trans_choice('filament.email_pilots.sent', 1));

    Livewire::test(EditUser::class, ['record' => $pilot->getRouteKey()])
        ->callAction('emailPilot', STAFF_MAIL)
        ->assertHasNoFormErrors();

    Notification::assertSentToTimes($pilot, StaffMessage::class, 2);
});

it('emails the selected pilots, and those who did not opt in only when told to', function (): void {
    $this->actingAs(createAdminUser());
    $optedIn = User::factory()->create(['opt_in' => true]);
    $optedOut = User::factory()->create(['opt_in' => false]);
    $unselected = User::factory()->create(['opt_in' => true]);
    $bulk = TestAction::make('emailSelected')->table()->bulk();

    Livewire::test(ListUsers::class)
        ->selectTableRecords([$optedIn->id, $optedOut->id])
        ->mountAction($bulk)
        ->assertMountedActionModalSee(trans_choice('filament.email_pilots.opted_out', 1))
        ->fillForm(STAFF_MAIL)
        ->callMountedAction()
        ->assertHasNoFormErrors();

    Notification::assertSentToTimes($optedIn, StaffMessage::class, 1);
    Notification::assertNotSentTo($optedOut, StaffMessage::class);

    Livewire::test(ListUsers::class)
        ->selectTableRecords([$optedIn->id, $optedOut->id])
        ->callAction($bulk, [...STAFF_MAIL, 'include_opted_out' => true]);

    Notification::assertSentToTimes($optedOut, StaffMessage::class, 1);
    Notification::assertNotSentTo($unselected, StaffMessage::class);
});

it('says so when nobody selected can be emailed', function (): void {
    $this->actingAs(createAdminUser());
    $pilots = User::factory()->count(2)->create(['opt_in' => false]);

    Livewire::test(ListUsers::class)
        ->selectTableRecords($pilots->modelKeys())
        ->callAction(TestAction::make('emailSelected')->table()->bulk(), STAFF_MAIL)
        ->assertNotified(__('filament.email_pilots.none_sent'));

    Notification::assertNothingSentTo($pilots);
});

it('refuses an empty message', function (): void {
    $this->actingAs(createAdminUser());
    $pilot = User::factory()->create();

    Livewire::test(ListUsers::class)
        ->callAction(TestAction::make('emailPilot')->table($pilot), ['subject' => '', 'body' => '<p></p>'])
        ->assertHasFormErrors(['subject' => 'required', 'body']);

    Notification::assertNothingSentTo($pilot);
});

it('needs the email-pilots permission', function (): void {
    expect(app(PermissionRegistry::class)->all())->toContain('email-pilots');

    $role = Role::factory()->create(['name' => 'staff', 'guard_name' => 'web']);
    foreach (['view:dashboard', 'view:user', 'edit:user', 'email-pilots'] as $name) {
        Permission::findOrCreate($name, 'web');
    }
    $role->givePermissionTo(['view:dashboard', 'view:user', 'edit:user']);
    $staff = User::factory()->create()->assignRole($role);
    $pilot = User::factory()->create();
    $deleted = User::factory()->create(['state' => UserState::DELETED]);

    $this->actingAs($staff);
    Livewire::test(ListUsers::class)
        ->assertActionHidden(TestAction::make('emailPilot')->table($pilot))
        ->assertActionHidden(TestAction::make('emailSelected')->table()->bulk());
    Livewire::test(EditUser::class, ['record' => $pilot->getRouteKey()])->assertActionHidden('emailPilot');

    $role->givePermissionTo('email-pilots');

    $this->actingAs($staff->fresh());
    Livewire::test(ListUsers::class)
        ->assertActionVisible(TestAction::make('emailPilot')->table($pilot))
        ->assertActionHidden(TestAction::make('emailPilot')->table($deleted))
        ->assertActionVisible(TestAction::make('emailSelected')->table()->bulk());
});
