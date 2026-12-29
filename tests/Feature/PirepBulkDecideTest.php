<?php

use App\Enums\PirepState;
use App\Filament\Resources\Pireps\Pages\ListPireps;
use App\Models\Pirep;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Actions\Testing\TestAction;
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

    Livewire::test(ListPireps::class)
        ->selectTableRecords([$older, $newer, $rejected])
        ->callAction(TestAction::make('acceptSelected')->table()->bulk())
        ->assertNotified('2 PIREPs accepted');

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
