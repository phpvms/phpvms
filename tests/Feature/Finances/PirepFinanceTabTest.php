<?php

declare(strict_types=1);

use App\Enums\PirepState;
use App\Filament\Resources\Pireps\PirepResource;
use App\Models\Journal;
use App\Models\Pirep;
use Database\Factories\JournalTransactionsFactory;
use Database\Seeders\RolesPermissionsSeeder;

/**
 * @param array<string, mixed> $attributes
 */
function pirepTabTx(Journal $journal, Pirep $pirep, array $attributes): void
{
    JournalTransactionsFactory::new()->create($attributes + [
        'journal_id'     => $journal->id,
        'credit'         => null,
        'debit'          => null,
        'currency'       => 'USD',
        'post_date'      => now()->toDateString(),
        'ref_model_type' => Pirep::class,
        'ref_model_id'   => $pirep->id,
    ]);
}

function pirepWithBooks(): Pirep
{
    test()->seed(RolesPermissionsSeeder::class);

    return Pirep::factory()->create(['state' => PirepState::ACCEPTED])->load('airline', 'user');
}

it('excludes the pilot pay credit from revenue', function (): void {
    $pirep = pirepWithBooks();
    pirepTabTx($pirep->airline->journal, $pirep, ['credit' => 1000, 'memo' => 'Fare row']);
    pirepTabTx($pirep->airline->journal, $pirep, ['debit' => 100, 'memo' => 'Pilot pay cost']);
    pirepTabTx($pirep->user->journal, $pirep, ['credit' => 100, 'memo' => 'Pilot pay income']);

    $this->actingAs(createAdminUser())
        ->get(PirepResource::getUrl('view', ['record' => $pirep]))
        ->assertSuccessful()
        ->assertSeeInOrder(['$10.00', '$1.00', '$9.00'], false);
});

it('shows each currency separately', function (): void {
    $pirep = pirepWithBooks();
    pirepTabTx($pirep->airline->journal, $pirep, ['credit' => 1000]);
    pirepTabTx($pirep->airline->journal, $pirep, ['credit' => 5000, 'currency' => 'EUR']);

    $this->actingAs(createAdminUser())
        ->get(PirepResource::getUrl('view', ['record' => $pirep]))
        ->assertSuccessful()
        ->assertSee('$10.00')
        ->assertSee(money(5000, 'EUR')->format())
        ->assertDontSee('$60.00');
});

it('formats amounts with the currency subunit', function (): void {
    $pirep = pirepWithBooks();
    pirepTabTx($pirep->airline->journal, $pirep, ['credit' => 5000, 'currency' => 'JPY']);

    $this->actingAs(createAdminUser())
        ->get(PirepResource::getUrl('view', ['record' => $pirep]))
        ->assertSuccessful()
        ->assertSee(money(5000, 'JPY')->format())
        ->assertDontSee('¥50.00');
});

it('marks pilot-journal rows in the transactions list', function (): void {
    $pirep = pirepWithBooks();
    pirepTabTx($pirep->airline->journal, $pirep, ['credit' => 1000]);

    $admin = createAdminUser();
    $this->actingAs($admin)
        ->get(PirepResource::getUrl('view', ['record' => $pirep]))
        ->assertDontSee(__('filament.finances.pilot_side'));

    pirepTabTx($pirep->user->journal, $pirep, ['credit' => 100]);

    $this->actingAs($admin)
        ->get(PirepResource::getUrl('view', ['record' => $pirep]))
        ->assertSee(__('filament.finances.pilot_side'));
});
