<?php

declare(strict_types=1);

use App\Filament\RelationManagers\FilesRelationManager;
use App\Filament\Resources\Airlines\Pages\EditAirline;
use App\Livewire\Filament\FileBuyers;
use App\Models\File;
use App\Models\JournalTransaction;
use App\Models\Purchase;
use App\Models\User;
use App\Services\PurchaseService;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

require_once __DIR__.'/../Purchases/Support.php';

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setServingStatus();

    $this->file = pricedFile(80000, ['disk' => null, 'path' => 'https://files.example.com/a.zip']);
    $this->pilot = pilotWith(100000);
    $this->purchase = app(PurchaseService::class)->buy($this->pilot, $this->file, 80000);
    $this->actingAs(createAdminUser());
});

function boughtFiles(): Testable
{
    return Livewire::test(FilesRelationManager::class, ['ownerRecord' => test()->file->owner, 'pageClass' => EditAirline::class]);
}

it('counts the buyers of a file', function (): void {
    Purchase::factory()->create(['item_id' => $this->file->id]);
    $free = File::factory()->create($this->file->only('ref_model_type', 'ref_model_id'));

    boughtFiles()
        ->assertTableColumnStateSet('purchases_count', 2, $this->file)
        ->assertTableActionVisible('buyers', $this->file)
        ->assertTableActionHidden('buyers', $free);
});

it('opens the buyers of a file', function (): void {
    boughtFiles()
        ->mountTableAction('buyers', $this->file)
        ->assertMountedActionModalSee($this->pilot->name);
});

it('lists who bought it and what they paid', function (): void {
    $this->file->update(['price' => 90000]);

    Livewire::test(FileBuyers::class, ['file' => $this->file])
        ->assertCanSeeTableRecords([$this->purchase])
        ->assertSee($this->pilot->name)
        ->assertSee('$800.00')
        ->assertDontSee('$900.00');
});

it('refunds a buyer', function (): void {
    Livewire::test(FileBuyers::class, ['file' => $this->file])
        ->callTableAction('refund', $this->purchase)
        ->assertHasNoTableActionErrors()
        ->assertCanNotSeeTableRecords([$this->purchase]);

    expect(Purchase::count())->toBe(0)
        ->and(app(PurchaseService::class)->balance($this->pilot)->getAmount())->toBe(100000);
});

it('still refunds when the airline of the file is deleted', function (): void {
    $this->file->owner->delete();

    Livewire::test(FileBuyers::class, ['file' => $this->file->fresh()])->callTableAction('refund', $this->purchase);

    expect(Purchase::count())->toBe(0);
});

it('is closed to staff who cannot change the airline', function (): void {
    $this->actingAs(User::factory()->create());

    Livewire::test(FileBuyers::class, ['file' => $this->file])->assertForbidden();
});

it('checks the permission again when refunding', function (): void {
    $buyers = Livewire::test(FileBuyers::class, ['file' => $this->file]);
    $this->actingAs(User::factory()->create());

    $buyers->call('mountAction', 'refund', [], ['table' => true, 'recordKey' => (string) $this->purchase->id])->assertForbidden();
    expect(Purchase::count())->toBe(1);
});

it('warns before deleting a file pilots bought', function (): void {
    boughtFiles()
        ->mountTableAction('delete', $this->file)
        ->assertMountedActionModalSee(trans_choice('filament.files.delete_bought', 1));
});

it('warns before deleting several files pilots bought', function (): void {
    Purchase::factory()->create(['item_id' => $this->file->id]);

    boughtFiles()
        ->mountTableBulkAction('delete', [$this->file])
        ->assertMountedActionModalSee(trans_choice('filament.files.delete_bought', 2));
});

it('keeps the purchase and the transactions when the file is deleted', function (): void {
    boughtFiles()->callTableAction('delete', $this->file)->assertHasNoTableActionErrors();

    expect(File::find($this->file->id))->toBeNull()
        ->and($this->purchase->fresh())->not->toBeNull()
        ->and(JournalTransaction::where('tags', 'purchase')->count())->toBe(2);
});
