<?php

declare(strict_types=1);

use App\Console\Commands\CreateAdmin;
use App\Features\Setup\Support\MigrationPaths;
use App\Features\Setup\Support\UpgradeCompleted;
use App\Filament\Setup\CreateFirstUser;
use App\Filament\Setup\SetupAirline;
use App\Models\Airline;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesPermissionsSeeder;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Symfony\Component\Console\Input\ArrayInput;
use Symfony\Component\Console\Output\BufferedOutput;

beforeEach(function (): void {
    $this->seed(RolesPermissionsSeeder::class);
    $this->dir = sys_get_temp_dir().'/phpvms-create-admin-'.uniqid();
    mkdir($this->dir);
    $completed = new UpgradeCompleted($this->dir.'/completed', databaseSignal: false);
    $completed->write();

    app()->instance(UpgradeCompleted::class, $completed);
    DB::table('users')->delete();

    // The test database never runs the data migrations, so say that nothing is pending.
    app()->instance(MigrationPaths::class, new class() extends MigrationPaths
    {
        public function pendingSchema(): array
        {
            return [];
        }

        public function pendingData(): array
        {
            return [];
        }
    });
});

afterEach(function (): void {
    array_map(unlink(...), glob($this->dir.'/*') ?: []);
    @rmdir($this->dir);
});

/**
 * Runs the command with the password piped in, as an installer does.
 *
 * @return array{int, string}
 */
function createAdmin(array $options = [], string $password = 'correct-horse-battery-9'): array
{
    $stream = fopen('php://memory', 'r+');
    fwrite($stream, $password."\n");
    rewind($stream);

    $input = new ArrayInput($options + [
        '--email'        => 'ada@example.com',
        '--airline-name' => 'Piped Air',
        '--airline-icao' => 'PIP',
    ]);
    $input->setStream($stream);

    $command = app(CreateAdmin::class);
    $command->setLaravel(app());

    $output = new BufferedOutput();

    return [$command->run($input, $output), $output->fetch()];
}

test('creates the admin and the airline on a new site', function (): void {
    [$code, $output] = createAdmin();

    $user = User::query()->sole();
    $airline = Airline::query()->where('icao', 'PIP')->sole();

    expect($code)->toBe(0)
        ->and($output)->not->toContain('correct-horse-battery-9')
        ->and($user->hasRole(Role::superAdminName()))->toBeTrue()
        ->and($user->airline_id)->toBe($airline->id)
        ->and(setting('general.setup_completed'))->toBeFalse()
        ->and(CreateFirstUser::canAccess())->toBeFalse()
        ->and(Auth::attempt(['email' => 'ada@example.com', 'password' => 'correct-horse-battery-9']))->toBeTrue();

    // The setup wizard keeps that airline instead of making a second one.
    Filament::setCurrentPanel('admin');
    $airlines = Airline::query()->count();

    Livewire::test(SetupAirline::class)
        ->assertSchemaStateSet(['airline_icao' => 'PIP', 'airline_name' => 'Piped Air'])
        ->fillForm(['airline_country' => 'us'])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(Airline::query()->count())->toBe($airlines)
        ->and($airline->refresh()->country)->toBe('us')
        ->and(setting('general.setup_completed'))->toBeTrue();
});

test('refuses when a user exists and changes nothing', function (): void {
    $existing = User::factory()->create(['email' => 'ada@example.com']);
    $before = $existing->refresh()->getAttributes();

    [$code, $output] = createAdmin();

    expect($code)->toBe(1)
        ->and($output)->toContain('A user already exists')
        ->and($existing->refresh()->getAttributes())->toBe($before)
        ->and(User::query()->count())->toBe(1)
        ->and(Airline::query()->where('icao', 'PIP')->exists())->toBeFalse();
});

test('invalid input creates nothing', function (array $options, string $password, string $field): void {
    [$code, $output] = createAdmin($options, $password);

    expect($code)->toBe(1)
        ->and($output)->toContain($field)
        ->and(User::withTrashed()->count())->toBe(0)
        ->and(Airline::query()->where('icao', 'PIP')->exists())->toBeFalse();
})->with([
    'bad email'          => [['--email' => 'not-an-email'], 'correct-horse-battery-9', 'valid email address'],
    'short password'     => [[], 'short', 'at least 8 characters'],
    'airline name alone' => [['--airline-icao' => null], 'correct-horse-battery-9', 'airline icao field'],
]);
