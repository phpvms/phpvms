<?php

declare(strict_types=1);

use App\Filament\RelationManagers\FilesRelationManager;
use App\Filament\Resources\Airlines\Pages\EditAirline;
use App\Models\Airline;
use App\Models\File;
use App\Models\Purchase;
use App\Models\User;
use App\Services\FileService;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setServingStatus();
    Storage::fake('local');
    Storage::fake('public');

    $this->airline = Airline::factory()->create();
    $this->actingAs(createAdminUser());
});

function airlineFile(array $attrs = []): File
{
    $disk = array_key_exists('disk', $attrs) ? $attrs['disk'] : 'local';
    if ($disk !== null) {
        Storage::disk($disk)->put('files/old.zip', 'old');
    }

    return File::factory()->create([
        'name'           => 'Livery',
        'disk'           => 'local',
        'path'           => 'files/old.zip',
        'ref_model_type' => Airline::class,
        'ref_model_id'   => test()->airline->id,
        ...$attrs,
    ]);
}

function filesManager(): Testable
{
    return Livewire::test(FilesRelationManager::class, ['ownerRecord' => test()->airline, 'pageClass' => EditAirline::class]);
}

function zip(): UploadedFile
{
    return UploadedFile::fake()->create('new.zip', 1);
}

it('saves the price in the smallest unit of the currency', function (string $currency, ?string $price, ?int $stored): void {
    updateSetting('units.currency', $currency);

    filesManager()
        ->callTableAction('create', data: ['name' => 'Livery', 'file' => zip(), 'price' => $price])
        ->assertHasNoTableActionErrors();

    expect(File::sole()->price)->toBe($stored);
})->with([
    'dollars'  => ['USD', '800', 80000],
    'cents'    => ['USD', '8.50', 850],
    'yen'      => ['JPY', '800', 800],
    'no price' => ['USD', null, null],
]);

it('refuses a negative price', function (): void {
    filesManager()
        ->callTableAction('create', data: ['name' => 'Livery', 'file' => zip(), 'price' => '-1'])
        ->assertHasTableActionErrors(['price']);
});

it('fills the form with what is stored', function (): void {
    $upload = airlineFile(['price' => 80000]);
    $link = airlineFile(['disk' => null, 'path' => 'https://files.example.com/a.zip']);

    filesManager()->mountTableAction('edit', $upload)->assertTableActionDataSet(['name' => 'Livery', 'price' => 800, 'url' => null]);
    filesManager()->mountTableAction('edit', $link)->assertTableActionDataSet(['price' => null, 'url' => 'https://files.example.com/a.zip']);
});

it('keeps the file and the price when only the name changes', function (): void {
    $file = airlineFile(['price' => 80000]);

    filesManager()->callTableAction('edit', $file, ['name' => 'Renamed'])->assertHasNoTableActionErrors();

    expect($file->refresh()->only('name', 'path', 'disk', 'price'))
        ->toBe(['name' => 'Renamed', 'path' => 'files/old.zip', 'disk' => 'local', 'price' => 80000]);
    Storage::disk('local')->assertExists('files/old.zip');
});

it('replaces the upload and keeps its buyers', function (): void {
    $file = airlineFile(['price' => 80000]);
    Purchase::factory()->create(['item_id' => $file->id]);

    filesManager()->callTableAction('edit', $file, ['file' => zip()])->assertHasNoTableActionErrors();

    expect(File::sole()->id)->toBe($file->id)
        ->and($file->refresh()->path)->not->toBe('files/old.zip')
        ->and($file->purchases()->count())->toBe(1);
    Storage::disk('local')->assertExists($file->path)->assertMissing('files/old.zip');
});

it('replaces the upload with a link', function (): void {
    $file = airlineFile();

    filesManager()->callTableAction('edit', $file, ['url' => 'https://files.example.com/a.zip'])->assertHasNoTableActionErrors();

    expect($file->refresh()->only('disk', 'path'))->toBe(['disk' => null, 'path' => 'https://files.example.com/a.zip']);
    Storage::disk('local')->assertMissing('files/old.zip');
});

it('replaces a link with an upload', function (): void {
    $file = airlineFile(['disk' => null, 'path' => 'https://files.example.com/a.zip']);

    filesManager()->callTableAction('edit', $file, ['file' => zip()])->assertHasNoTableActionErrors();

    expect($file->refresh()->disk)->toBe('local');
    Storage::disk('local')->assertExists($file->path);
});

it('needs a link or a file when the link is removed', function (): void {
    $file = airlineFile(['disk' => null, 'path' => 'https://files.example.com/a.zip']);

    filesManager()->callTableAction('edit', $file, ['url' => null])->assertHasTableActionErrors(['url']);
});

it('moves an old upload out of the web folder when it gets a price', function (?string $disk): void {
    Storage::disk('public')->put('files/old.zip', 'old');
    $file = airlineFile(['disk' => $disk]);

    filesManager()->callTableAction('edit', $file, ['price' => '800'])->assertHasNoTableActionErrors();

    expect($file->refresh()->only('disk', 'price'))->toBe(['disk' => 'local', 'price' => 80000])
        ->and(Storage::disk('local')->get($file->path))->toBe('old');
    Storage::disk('public')->assertMissing('files/old.zip');
})->with(['public disk' => 'public', 'no disk stored' => null]);

it('does not overwrite another private file when moving', function (): void {
    Storage::disk('local')->put('files/old.zip', 'someone else');
    $file = airlineFile(['disk' => 'public']);

    filesManager()->callTableAction('edit', $file, ['price' => '800'])->assertHasNoTableActionErrors();

    expect(Storage::disk('local')->get('files/old.zip'))->toBe('someone else')
        ->and(Storage::disk('local')->get($file->refresh()->path))->toBe('old');
});

it('leaves a file free when its stored file is missing', function (string $disk): void {
    $file = airlineFile(['disk' => $disk]);
    Storage::disk($disk)->delete('files/old.zip');

    filesManager()
        ->callTableAction('edit', $file, ['price' => '800'])
        ->assertHasTableActionErrors(['price']);

    expect($file->refresh()->only('disk', 'price'))->toBe(['disk' => $disk, 'price' => null]);
})->with(['public', 'local']);

it('still renames a priced file whose stored file is missing', function (): void {
    $file = airlineFile(['price' => 80000]);
    Storage::disk('local')->delete('files/old.zip');

    filesManager()->callTableAction('edit', $file, ['name' => 'Renamed'])->assertHasNoTableActionErrors();

    expect($file->refresh()->name)->toBe('Renamed');
});

it('leaves a file free when the public copy cannot be removed', function (): void {
    $file = airlineFile(['disk' => 'public']);
    $real = Storage::disk('public');
    $stuck = Mockery::mock($real)->makePartial();
    $stuck->shouldReceive('delete')->andReturnFalse();
    Storage::set('public', $stuck);

    filesManager()
        ->callTableAction('edit', $file, ['price' => '800'])
        ->assertHasTableActionErrors(['price']);

    expect($file->refresh()->only('disk', 'path', 'price'))->toBe(['disk' => 'public', 'path' => 'files/old.zip', 'price' => null])
        ->and(Storage::disk('local')->allFiles())->toBe([]);
});

it('keeps the public copy when the new location cannot be saved', function (): void {
    $file = airlineFile(['disk' => 'public']);
    DB::beforeExecuting(function (string $query): void {
        if (preg_match('/^update .files./i', $query) === 1) {
            throw new RuntimeException('The database is gone');
        }
    });

    filesManager()
        ->callTableAction('edit', $file, ['price' => '800'])
        ->assertHasTableActionErrors(['price']);

    expect($file->refresh()->only('disk', 'path', 'price'))->toBe(['disk' => 'public', 'path' => 'files/old.zip', 'price' => null])
        ->and(Storage::disk('local')->allFiles())->toBe([]);
    Storage::disk('public')->assertExists('files/old.zip');
});

it('keeps files that share the same upload working', function (): void {
    $file = airlineFile(['disk' => 'public']);
    $twin = airlineFile(['disk' => null]);

    filesManager()->callTableAction('edit', $file, ['price' => '800'])->assertHasNoTableActionErrors();

    expect($twin->refresh()->only('disk', 'path', 'price'))->toBe([...$file->refresh()->only('disk', 'path'), 'price' => null]);

    filesManager()->callTableAction('edit', $file, ['file' => zip()])->assertHasNoTableActionErrors();
    Storage::disk('local')->assertExists($twin->path);
});

it('warns that a paid link can be shared', function (): void {
    $file = airlineFile(['disk' => null, 'path' => 'https://files.example.com/a.zip', 'price' => 80000]);

    filesManager()->mountTableAction('edit', $file)->assertMountedActionModalSee(__('filament.files.link_warning'));
});

it('hides editing from staff who cannot change the airline', function (): void {
    $file = airlineFile();
    $this->actingAs(User::factory()->create());

    filesManager()->assertTableActionHidden('edit', $file);
});

it('deletes a shared upload only with the last file that uses it', function (bool $bulk): void {
    $file = airlineFile();
    $twin = airlineFile(['price' => 80000]);
    $delete = fn (File $record): Testable => $bulk
        ? filesManager()->callTableBulkAction('delete', [$record])
        : filesManager()->callTableAction('delete', $record);

    $delete($file);
    expect(File::pluck('id')->all())->toBe([$twin->id]);
    Storage::disk('local')->assertExists('files/old.zip');

    $delete($twin);
    expect(File::count())->toBe(0);
    Storage::disk('local')->assertMissing('files/old.zip');
})->with(['one by one' => false, 'in bulk' => true]);

it('keeps a shared upload when the owner of the other file is removed', function (): void {
    $file = airlineFile();
    airlineFile();

    app(FileService::class)->removeFile($file);

    Storage::disk('local')->assertExists('files/old.zip');
});
