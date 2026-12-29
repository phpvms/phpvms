<?php

use App\Enums\PirepState;
use App\Filament\Resources\Pireps\Pages\ListPireps;
use App\Models\Pirep;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
use Filament\Notifications\Livewire\Notifications;
use Filament\Notifications\NotificationMailbox;
use Livewire\Livewire;
use Spatie\Permission\Models\Permission;

beforeEach(fn () => $this->seed(RolesPermissionsSeeder::class));

it('accepts the selected pending PIREPs, oldest first, and skips the rest', function (): void {
    $this->actingAs(createAdminUser());

    $pilot = User::factory()->create(['flights' => 0]);
    $pending = fn (int $hoursAgo): Pirep => Pirep::factory()->create([
        'user_id'      => $pilot->id,
        'state'        => PirepState::PENDING,
        'submitted_at' => now()->subHours($hoursAgo),
    ]);
    $older = $pending(2);
    $newer = $pending(1);
    $rejected = Pirep::factory()->create(['state' => PirepState::REJECTED]);

    // "All" lists the rejected one too, and lists newest first
    Livewire::withQueryParams(['tab' => 'all'])
        ->test(ListPireps::class)
        ->selectTableRecords([$older, $newer, $rejected])
        ->callAction(TestAction::make('acceptSelected')->table()->bulk());

    // assertNotified() cannot read the body, so pull the notice the way it does
    app(NotificationMailbox::class)->flush();
    $notices = new Notifications();
    $notices->mount();
    $notices->pullNotifications();

    expect($notices->notifications->sole()->getTitle())->toBe('2 PIREPs accepted')
        ->and((string) $notices->notifications->sole()->getBody())->toContain('1 skipped because it was not In-Review.');

    expect($older->refresh()->state)->toBe(PirepState::ACCEPTED)
        ->and($newer->refresh()->state)->toBe(PirepState::ACCEPTED)
        ->and($rejected->refresh()->state)->toBe(PirepState::REJECTED)
        ->and($pilot->refresh()->flights)->toBe(2)
        ->and($pilot->last_pirep_id)->toBe($newer->id);

    // Nothing skipped: Filament takes its success path, with its own notice
    $others = Pirep::factory()->count(2)->create(['state' => PirepState::PENDING]);

    Livewire::test(ListPireps::class)
        ->selectTableRecords($others)
        ->callAction(TestAction::make('rejectSelected')->table()->bulk())
        ->assertNotified('2 PIREPs rejected');
});

it('does not offer the decisions to a user who may only view PIREPs', function (): void {
    $user = User::factory()->create();
    $user->givePermissionTo(
        Permission::findOrCreate('view-any:pirep'),
        Permission::findOrCreate('view:pirep'),
    );
    $this->actingAs($user);
    $pirep = Pirep::factory()->create(['state' => PirepState::PENDING]);

    Livewire::test(ListPireps::class)
        ->assertCanSeeTableRecords([$pirep])
        ->assertActionHidden(TestAction::make('acceptSelected')->table()->bulk())
        ->assertActionHidden(TestAction::make('rejectSelected')->table()->bulk())
        ->assertActionHidden(TestAction::make('accept')->table($pirep));
});

it('opens on the review queue, oldest first, unless the URL names a tab', function (): void {
    $this->actingAs(createAdminUser());

    $older = Pirep::factory()->create(['state' => PirepState::PENDING, 'submitted_at' => now()->subHours(2)]);
    $newer = Pirep::factory()->create(['state' => PirepState::PENDING, 'submitted_at' => now()->subHour()]);
    $accepted = Pirep::factory()->create(['state' => PirepState::ACCEPTED, 'submitted_at' => now()]);

    // A state filter kept from an earlier visit must not empty the queue
    Livewire::test(ListPireps::class)->set('tableFilters.state.value', PirepState::ACCEPTED->value);

    Livewire::test(ListPireps::class)
        ->assertSet('activeTab', 'needs_review')
        ->assertCanSeeTableRecords([$older, $newer], inOrder: true)
        ->assertCanNotSeeTableRecords([$accepted]);

    Livewire::withQueryParams(['tab' => 'all'])
        ->test(ListPireps::class)
        ->assertCanSeeTableRecords([$accepted, $newer, $older], inOrder: true);
});

it('updates the menu counts and the page figures after a decision in the slide-over', function (): void {
    $this->actingAs(createAdminUser());
    $pirep = Pirep::factory()->create(['state' => PirepState::PENDING]);
    $pendingFigure = fn (int $count): string => '<b>'.$count.'</b><em>'.__('pireps.state.pending').'</em>';

    Livewire::test(ListPireps::class)
        ->assertSeeHtml($pendingFigure(1))
        ->mountAction(TestAction::make('peek')->table($pirep))
        ->callAction('accept')
        ->assertDispatched('refresh-sidebar')
        ->assertDispatched('refresh-topbar')
        ->assertSeeHtml($pendingFigure(0));
});
