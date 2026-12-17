<?php

declare(strict_types=1);

use App\Enums\AwardTrigger;
use App\Enums\UserState;
use App\Filament\Resources\Awards\Pages\EditAward;
use App\Models\Award;
use App\Models\User;
use App\Models\UserAward;
use App\Services\Awards\AwardRunService;
use App\Services\Awards\CriteriaCompilationFailed;
use Database\Seeders\RolesPermissionsSeeder;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

/*
 * Filament's RuleBuilder strips a rule whose shape it cannot read, or whose
 * constraint is not registered, while hydrating. Left alone, the compiler
 * then builds an unfiltered users query (a grant to everyone) and the edit
 * page opens an empty criteria form that clears the ruleset on save.
 */

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->actingAs(createAdminUser());
});

/**
 * Stored directly: the admin form never writes these shapes.
 *
 * @param array<string, mixed> $tree
 */
function storeRawConditions(Award $award, array $tree): void
{
    DB::table('award_rules')->insert([
        'award_id'   => $award->id,
        'conditions' => json_encode($tree, JSON_THROW_ON_ERROR),
        'created_at' => now(),
        'updated_at' => now(),
    ]);
}

it('refuses to run an award whose rule has malformed data', function (array $tree): void {
    $award = Award::factory()->create(['trigger' => AwardTrigger::User, 'active' => 1]);
    storeRawConditions($award, $tree);
    User::factory()->count(3)->create(['state' => UserState::ACTIVE]);

    expect(fn () => app(AwardRunService::class)->run($award->fresh()))
        ->toThrow(CriteriaCompilationFailed::class);

    expect(UserAward::count())->toBe(0);
})->with([
    'data is a string'     => [['r1' => ['type' => 'flights', 'data' => 'oops']]],
    'operator not string'  => [['r1' => ['type' => 'flights', 'data' => ['operator' => 5, 'settings' => []]]]],
    'settings is a string' => [['r1' => ['type' => 'flights', 'data' => ['operator' => 'isMin', 'settings' => 'x']]]],
    'or groups not array'  => [['r1' => ['type' => 'or', 'data' => ['groups' => 'x']]]],
]);

it('warns on the edit page when a stored rule cannot be loaded', function (array $tree): void {
    $award = Award::factory()->create(['trigger' => AwardTrigger::User]);
    storeRawConditions($award, $tree);

    Livewire::test(EditAward::class, ['record' => $award->getRouteKey()])
        ->assertSuccessful()
        ->assertNotified(__('filament.award_conditions_unreadable'));
})->with([
    'malformed data'     => [['r1' => ['type' => 'flights', 'data' => 'oops']]],
    'unknown constraint' => [['r1' => ['type' => 'never-existed', 'data' => ['operator' => 'isMin', 'settings' => []]]]],
]);
