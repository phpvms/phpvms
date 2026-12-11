<?php

declare(strict_types=1);

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

function moveUploadsMigration(): object
{
    return require base_path('database/migrations_data/2026_12_11_000000_move_uploads_to_public_disk.php');
}

// The migration deletes what it moves, so point public_path() at a scratch directory
// and leave the checkout's public/uploads alone.
beforeEach(function (): void {
    $this->publicPath = public_path();
    $this->scratch = storage_path('framework/testing/move-uploads-'.uniqid());
    app()->usePublicPath($this->scratch);

    $this->disk = Storage::fake(config('filesystems.public_files'));

    foreach (['awards/wings.png' => 'award', 'files/manual.pdf' => 'file', 'logo.png' => 'root', '.gitignore' => '*'] as $path => $body) {
        File::ensureDirectoryExists(dirname(public_path('uploads/'.$path)));
        File::put(public_path('uploads/'.$path), $body);
    }
});

afterEach(function (): void {
    app()->usePublicPath($this->publicPath);
    File::deleteDirectory($this->scratch);
});

it('moves every legacy upload onto the public files disk under the same path', function (): void {
    moveUploadsMigration()->up();

    expect($this->disk->get('awards/wings.png'))->toBe('award')
        ->and($this->disk->get('files/manual.pdf'))->toBe('file')
        ->and($this->disk->get('logo.png'))->toBe('root')
        ->and($this->disk->exists('.gitignore'))->toBeFalse()
        ->and(File::exists(public_path('uploads/awards/wings.png')))->toBeFalse()
        ->and(File::exists(public_path('uploads/logo.png')))->toBeFalse()
        ->and($this->disk->allFiles())->not->toContain('.logo.png.tmp');
});

it('keeps a file already on the disk and is safe to run again', function (): void {
    $this->disk->put('awards/wings.png', 'current');

    moveUploadsMigration()->up();
    moveUploadsMigration()->up();

    expect($this->disk->get('awards/wings.png'))->toBe('current')
        ->and(File::exists(public_path('uploads/awards/wings.png')))->toBeFalse();
});

it('does nothing when there is no public/uploads directory', function (): void {
    File::deleteDirectory(public_path('uploads'));

    moveUploadsMigration()->up();

    expect($this->disk->allFiles())->toBe([]);
});

it('redirects a legacy /uploads URL to the file on the public files disk', function (): void {
    $this->get('/uploads/awards/wings.png')
        ->assertRedirect($this->disk->url('awards/wings.png'))
        ->assertStatus(301);
});

it('stores public uploads under storage/app/public, served from /storage', function (): void {
    // The shipped public disk, not public_files, which may point at s3/r2.
    $disk = config('filesystems.disks.public');

    expect($disk['root'])->toBe(storage_path('app/public'))
        ->and($disk['url'])->toEndWith('/storage')
        ->and(config('filesystems.links'))->toHaveKey($this->publicPath.DIRECTORY_SEPARATOR.'storage');
});

// A failed copy must keep the original and fail the migration, so the rerun can finish it.
it('keeps the original when a copy fails, then moves it on the rerun', function (string $failing): void {
    $name = config('filesystems.public_files');
    $broken = Mockery::mock($this->disk)->makePartial();
    $broken->shouldReceive($failing)->andReturnFalse();
    Storage::set($name, $broken);

    expect(function (): void {
        moveUploadsMigration()->up();
    })->toThrow(RuntimeException::class, 'awards/wings.png')
        ->and(File::get(public_path('uploads/awards/wings.png')))->toBe('award')
        ->and($this->disk->exists('awards/wings.png'))->toBeFalse()
        ->and($this->disk->exists('awards/.wings.png.tmp'))->toBeFalse();

    Storage::set($name, $this->disk);
    moveUploadsMigration()->up();

    expect($this->disk->get('awards/wings.png'))->toBe('award')
        ->and(File::exists(public_path('uploads/awards/wings.png')))->toBeFalse();
})->with(['writeStream', 'move']);
