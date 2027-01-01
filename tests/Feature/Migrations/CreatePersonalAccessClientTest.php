<?php

declare(strict_types=1);

use App\Features\Setup\Steps\SeedCore;
use App\Features\Setup\Support\CoreSeeds;
use App\Features\Setup\Support\StepContext;
use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Laravel\Passport\Client;
use Laravel\Passport\ClientRepository;

function personalAccessClientMigration(): Migration
{
    return require base_path('database/migrations_data/2027_01_01_000000_create_personal_access_client.php');
}

it('lets a user create a token on an updated site that had no client', function (): void {
    expect(Client::query()->count())->toBe(0);

    personalAccessClientMigration()->up();

    expect(User::factory()->create()->createToken('test')->accessToken)->toBeString()->not->toBeEmpty()
        ->and(Client::query()->count())->toBe(1);
});

it('adds no second client when one exists', function (): void {
    $client = app(ClientRepository::class)->createPersonalAccessGrantClient('Existing');

    personalAccessClientMigration()->up();

    expect(Client::query()->pluck('id')->all())->toBe([$client->id]);
});

it('creates a client when the only one is revoked', function (): void {
    $revoked = app(ClientRepository::class)->createPersonalAccessGrantClient('Revoked');
    $revoked->forceFill(['revoked' => true])->save();

    personalAccessClientMigration()->up();

    expect(app(ClientRepository::class)->personalAccessClient('users')->id)->not->toBe($revoked->id)
        ->and($revoked->refresh()->revoked)->toBeTrue();
});

it('leaves a fresh install with exactly one client', function (): void {
    // The seed step runs before the data migrations.
    app(SeedCore::class)->run(new StepContext(true, static function (string $line): void {}, static function (int $done, int $total, ?string $item): void {}));
    personalAccessClientMigration()->up();

    expect(Client::query()->count())->toBe(1);
});

it('restores a deleted client when the core seeds are synced', function (): void {
    app(CoreSeeds::class)->sync();
    Client::query()->delete();

    app(CoreSeeds::class)->sync();
    app(CoreSeeds::class)->sync();

    expect(Client::query()->count())->toBe(1);
});
