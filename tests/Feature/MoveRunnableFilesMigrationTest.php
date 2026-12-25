<?php

declare(strict_types=1);

use App\Models\Airline;
use App\Models\File;
use Illuminate\Support\Facades\Storage;

it('makes old pages in the Files tab download only', function (): void {
    $public = Storage::fake('public');
    $private = Storage::fake('local');
    $airline = Airline::factory()->create();

    $row = function (string $path, ?string $disk = 'public', bool $stored = true) use ($airline, $public): File {
        if ($stored) {
            $public->put($path, 'body of '.$path);
        }

        return File::factory()->create([
            'ref_model_type' => Airline::class,
            'ref_model_id'   => $airline->id,
            'disk'           => $disk,
            'path'           => $path,
            'public'         => false,
        ]);
    };

    $missing = $row('files/gone.html', stored: false);
    $html = $row('files/page.HTML');
    $svg = $row('files/pic.svg', disk: null);
    $php = $row('files/tool.php');
    $pdf = $row('files/manual.pdf');

    // Another file already holds this path on the private disk.
    $private->put('files/taken.html', 'other body');
    $taken = $row('files/taken.html');

    $migration = require base_path('database/migrations_data/2026_12_25_000000_make_uploaded_pages_download_only.php');
    $migration->up();
    $migration->up();

    foreach ([$html, $svg, $php] as $file) {
        expect($file->refresh()->disk)->toBe('local')
            ->and($private->get($file->path))->toBe('body of '.$file->path)
            ->and($public->exists($file->path))->toBeFalse();
    }

    expect($pdf->refresh()->disk)->toBe('public')
        ->and($public->exists($pdf->path))->toBeTrue()
        ->and($missing->refresh()->disk)->toBe('public')
        ->and($taken->refresh()->disk)->toBe('public')
        ->and($private->get($taken->path))->toBe('other body')
        ->and($public->exists($taken->path))->toBeTrue();

    // Private files still ask for a login.
    $this->get($html->url)->assertRedirect();
    $this->actingAs(createAdminUser())->get($html->url)->assertDownload();

    config(['phpvms.registration.email_verification' => true]);
    $this->actingAs(createAdminUser(['email_verified_at' => null]))
        ->get($html->url)
        ->assertRedirect(route('verification.notice'));
});
