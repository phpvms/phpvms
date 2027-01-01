<?php

declare(strict_types=1);

use App\Enums\ImportExportType;
use App\Exceptions\FileTypeNotAllowed;
use App\Filament\Backups\Backups;
use App\Filament\Pages\NotificationSettings;
use App\Filament\Pages\Settings;
use App\Filament\Pages\SystemUpdates;
use App\Filament\RelationManagers\FilesRelationManager;
use App\Filament\Resources\Airlines\Pages\EditAirline;
use App\Filament\Resources\Airports\Pages\ListAirports;
use App\Filament\Resources\Expenses\Pages\ManageExpenses;
use App\Filament\Resources\Fares\Pages\ListFares;
use App\Filament\Resources\FlightBundles\Pages\EditFlightBundle;
use App\Filament\Resources\FlightBundles\RelationManagers\FlightsRelationManager;
use App\Filament\Resources\Invites\InviteResource;
use App\Filament\Resources\Roles\Pages\EditRole;
use App\Filament\Resources\Roles\RoleResource;
use App\Filament\Resources\Subfleets\Pages\EditSubfleet;
use App\Filament\Resources\Subfleets\Pages\ListSubfleets;
use App\Filament\Resources\Subfleets\RelationManagers\AircraftRelationManager;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Livewire\Filament\ClearCaches;
use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Expense;
use App\Models\Fare;
use App\Models\File;
use App\Models\Flight;
use App\Models\FlightBundle;
use App\Models\Pirep;
use App\Models\Role;
use App\Models\SimBrief;
use App\Models\Subfleet;
use App\Models\User;
use App\Services\FileService;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Modules\AddonManager\Filament\Pages\Addons;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    Filament::setServingStatus();
    Model::preventLazyLoading(false);
});

function staffWith(string ...$permissions): User
{
    $role = Role::create(['name' => 'staff-'.uniqid(), 'guard_name' => 'web']);
    $role->givePermissionTo(['view:dashboard', ...$permissions]);

    $user = User::factory()->create();
    $user->assignRole($role);

    return $user->fresh();
}

it('lets staff change only accounts within their own permissions', function (): void {
    $admin = createAdminUser();
    $senior = staffWith('view:user', 'edit:user', 'edit:airline');
    $pilot = User::factory()->create();
    $editor = staffWith('view:user', 'edit:user', 'delete:user');
    $this->actingAs($editor);

    foreach ([$admin, $senior] as $target) {
        Livewire::test(EditUser::class, ['record' => $target->id])->assertForbidden();
        expect($editor->can('delete', $target))->toBeFalse();
    }

    Livewire::test(EditUser::class, ['record' => $pilot->id])->assertOk();

    Livewire::test(ListUsers::class)->callTableBulkAction('delete', [$admin, $senior, $pilot]);

    expect(User::find($admin->id))->not->toBeNull()
        ->and(User::find($senior->id))->not->toBeNull()
        ->and(User::find($pilot->id))->toBeNull();
});

it('saves only permissions the role editor holds', function (): void {
    $editor = staffWith('view:role', 'edit:role', 'delete:role');
    $own = $editor->roles->first();
    $senior = staffWith('edit:user')->roles->first();
    $this->actingAs($editor);

    RoleResource::syncRolePermissions($own, ['view:role', 'edit:role', 'edit:user']);
    expect($own->fresh()->hasPermissionTo('edit:user'))->toBeFalse()
        ->and($editor->can('update', $senior))->toBeFalse()
        ->and($editor->can('delete', $senior))->toBeFalse();

    Livewire::test(EditRole::class, ['record' => $own->id])
        ->set('data.permissions.resource_user', ['edit:user'])
        ->call('save')
        ->assertHasFormErrors();
});

dataset('imports', [
    'airports'  => [ImportExportType::AIRPORT, ListAirports::class, null, 'airports.csv', Airport::class],
    'fares'     => [ImportExportType::FARES, ListFares::class, null, 'fares.csv', Fare::class],
    'expenses'  => [ImportExportType::EXPENSES, ManageExpenses::class, null, 'expenses.csv', Expense::class],
    'subfleets' => [ImportExportType::SUBFLEETS, ListSubfleets::class, null, 'subfleets.csv', Subfleet::class],
    'aircraft'  => [ImportExportType::AIRCRAFT, AircraftRelationManager::class, EditSubfleet::class, 'aircraft.csv', Aircraft::class],
    'flights'   => [ImportExportType::FLIGHTS, FlightsRelationManager::class, EditFlightBundle::class, 'flights.csv', Flight::class],
]);

it('imports a CSV file through the action, and deletes only with the delete permission', function (
    ImportExportType $type,
    string $component,
    ?string $page,
    string $csv,
    string $model,
): void {
    Storage::fake('local');
    Airline::factory()->create(['icao' => 'VMS']);
    $parameters = match ($page) {
        EditSubfleet::class     => ['ownerRecord' => Subfleet::factory()->create(), 'pageClass' => $page],
        EditFlightBundle::class => ['ownerRecord' => FlightBundle::factory()->create(), 'pageClass' => $page],
        default                 => [],
    };
    $subject = str($model)->classBasename()->kebab();
    $keep = $model::factory()->create();

    $this->actingAs(staffWith("view:{$subject}", "edit:{$subject}", 'view:subfleet', 'edit:subfleet', 'edit:flight-bundle'));

    $call = function (array $data) use ($component, $page, $parameters, $csv) {
        $file = UploadedFile::fake()->createWithContent($csv, file_get_contents(base_path('tests/data/'.$csv)));
        $test = Livewire::test($component, $parameters);
        $data = ['file' => $file, ...$data];

        return $page === null
            ? $test->callAction('import', $data)
            : $test->callTableAction('import', data: $data);
    };

    $before = $model::count();
    $call(['deletePrevious' => $type === ImportExportType::FLIGHTS ? 'all' : true]);

    expect($model::count())->toBeGreaterThan($before)
        ->and($model::find($keep->getKey()))->not->toBeNull();
})->with('imports');

it('deletes existing data on import for staff who may delete', function (): void {
    Storage::fake('local');
    $old = Airport::factory()->create(['icao' => 'ZZZZ', 'id' => 'ZZZZ']);
    $this->actingAs(staffWith('view:airport', 'edit:airport', 'delete:airport'));

    Livewire::test(ListAirports::class)->callAction('import', [
        // Without the fixture's bad last row, which would stop the delete
        'file'           => UploadedFile::fake()->createWithContent('airports.csv', implode('', array_slice(file(base_path('tests/data/airports.csv')), 0, 3))),
        'deletePrevious' => true,
    ]);

    expect(Airport::find($old->id))->toBeNull()
        ->and(Airport::find('KAUS'))->not->toBeNull();
});

it('offers no import without the edit permission', function (): void {
    $this->actingAs(staffWith('view:airport'));

    Livewire::test(ListAirports::class)
        ->assertActionHidden('import')
        ->assertActionHidden('findMissingAirports');
});

it('serves uploaded files as downloads', function (): void {
    Storage::fake('local');
    Storage::fake('public');
    $airline = Airline::factory()->create();
    $this->actingAs(createAdminUser());

    $manager = fn () => Livewire::test(FilesRelationManager::class, ['ownerRecord' => $airline, 'pageClass' => EditAirline::class]);

    $manager()
        ->callTableAction('create', data: ['name' => 'page', 'file' => UploadedFile::fake()->createWithContent('page.html', '<script></script>')])
        ->assertHasTableActionErrors();

    $manager()
        ->callTableAction('create', data: ['name' => 'pic', 'file' => UploadedFile::fake()->createWithContent('pic.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script/></svg>')])
        ->assertHasNoTableActionErrors();

    $file = File::sole();
    expect($file->disk)->toBe('local')
        ->and($file->url)->toBe(route('frontend.downloads.download', [$file->id]))
        ->and(Storage::disk('public')->allFiles())->toBe([]);

    auth()->logout();
    expect($this->get($file->url)->assertDownload()->headers->get('content-disposition'))->toStartWith('attachment');

    $private = app(FileService::class)->saveFile(UploadedFile::fake()->create('manual.PDF', 1), 'files', ['name' => 'm']);
    expect($private->disk)->toBe('local')->and($private->path)->toEndWith('.pdf');
    $this->get($private->url)->assertRedirect();

    expect(fn () => app(FileService::class)->saveFile(UploadedFile::fake()->create('x.html', 1), 'files', []))
        ->toThrow(FileTypeNotAllowed::class);
});

it('leaves secret settings and invite links out for view-only staff', function (): void {
    updateSetting('simbrief.api_key', 'simbrief-secret-value');
    updateSetting('captcha.secret_key', 'captcha-secret-value');
    updateSetting('notifications.discord_private_route', 'https://discord.invalid/webhooks/secret-value');
    updateSetting('general.invite_only_registrations', true);
    $this->actingAs(staffWith('view:settings', 'view:notification-settings'));

    Livewire::test(Settings::class)
        ->assertOk()
        ->assertDontSee('secret-value');

    Livewire::test(NotificationSettings::class)
        ->assertOk()
        ->assertDontSee('secret-value');

    expect(InviteResource::canAccess())->toBeFalse();
});

it('needs edit permission for installs, cache rebuilds, updates and backups', function (): void {
    $this->actingAs(staffWith('view:modules', 'view:maintenance'));

    Livewire::test(Addons::class)->assertActionHidden('uploadZip');
    Livewire::test(ClearCaches::class)->call('clear')->assertForbidden();
    Livewire::test(SystemUpdates::class)->call('start')->assertForbidden();

    $this->actingAs(staffWith('view:backups'));
    Livewire::test(Backups::class)->call('create', 'only-db')->assertForbidden();
});

it('cleans the SimBrief flight plan text', function (): void {
    updateSetting('general.theme', 'seven');
    $pirep = Pirep::factory()->create();
    $ofp = json_decode(readDataFile('simbrief/briefing.json'), true);
    $ofp['text']['plan_html'] = '<pre>OFP-TEXT<img src="x" onerror="ran()"></pre>';
    Storage::put('simbrief/script.json', json_encode($ofp));
    $simbrief = SimBrief::factory()->create([
        'id'            => Str::uuid()->toString(),
        'user_id'       => $pirep->user_id,
        'flight_id'     => $pirep->flight_id,
        'aircraft_id'   => $pirep->aircraft_id,
        'pirep_id'      => null,
        'ofp_json_path' => 'simbrief/script.json',
    ]);

    $this->actingAs($pirep->user)
        ->get(route('frontend.simbrief.briefing', [$simbrief->id]))
        ->assertOk()
        ->assertSee('OFP-TEXT', false)
        ->assertDontSee('ran()', false);
});
