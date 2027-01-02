<?php

declare(strict_types=1);

use App\Models\File;
use App\Models\Purchase;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

require_once __DIR__.'/Support.php';

beforeEach(function (): void {
    Storage::fake('local');
    Storage::disk('local')->put('files/livery.zip', 'livery');
});

function storedFile(array $attrs = []): File
{
    return pricedFile(800, ['disk' => 'local', 'path' => 'files/livery.zip', 'public' => false, ...$attrs]);
}

function ownerOf(File $file, array $attrs = []): User
{
    $user = User::factory()->create($attrs);
    Purchase::factory()->create(['user_id' => $user->id, 'item_id' => $file->id]);

    return $user;
}

it('serves a priced file to its owner', function (): void {
    $file = storedFile();

    $this->actingAs(ownerOf($file))->get(route('frontend.downloads.download', $file->id))->assertDownload();
    expect($file->refresh()->download_count)->toBe(1);
});

it('refuses a pilot who did not buy it', function (bool $public): void {
    $file = storedFile(['public' => $public]);

    $this->actingAs(User::factory()->create())
        ->get(route('frontend.downloads.download', $file->id))
        ->assertRedirect(route('frontend.downloads.index'));
    expect($file->refresh()->download_count)->toBe(0);
})->with(['private' => false, 'public' => true]);

it('sends a guest to login even when the file is public', function (): void {
    $this->get(route('frontend.downloads.download', storedFile(['public' => true])->id))
        ->assertRedirect(config('phpvms.login_redirect'));
});

it('asks an unverified owner to verify first', function (): void {
    config(['phpvms.registration.email_verification' => true]);
    $file = storedFile(['public' => true]);

    $this->actingAs(ownerOf($file, ['email_verified_at' => null]))
        ->get(route('frontend.downloads.download', $file->id))
        ->assertRedirect(route('verification.notice'));
});

it('only sends the owner to an external URL', function (): void {
    $file = storedFile(['disk' => null, 'path' => 'https://files.example.com/livery.zip']);
    $url = route('frontend.downloads.download', $file->id);

    $this->actingAs(User::factory()->create())->get($url)->assertRedirect(route('frontend.downloads.index'));
    $this->actingAs(ownerOf($file))->get($url)->assertRedirect('https://files.example.com/livery.zip');
});

it('still serves the owner when the airline of the file is deleted', function (): void {
    $file = storedFile();
    $user = ownerOf($file);
    $file->owner->delete();

    $this->actingAs($user)->get(route('frontend.downloads.download', $file->id))->assertDownload();
});

it('sends the owner to a short-lived link on a cloud disk', function (): void {
    Storage::fake('s3');
    Storage::disk('s3')->buildTemporaryUrlsUsing(
        fn (string $path, DateTimeInterface $expires): string => 'https://cloud.example.com/'.$path.'?for='.(int) round(now()->diffInMinutes($expires))
    );
    $file = storedFile(['disk' => 's3']);

    $this->actingAs(ownerOf($file))
        ->get(route('frontend.downloads.download', $file->id))
        ->assertRedirect('https://cloud.example.com/files/livery.zip?for=5');
});

it('streams from a remote disk that has no temporary links', function (): void {
    config(['filesystems.disks.remote.driver' => 'ftp']);
    Storage::set('remote', Storage::build(['driver' => 'local', 'root' => Storage::disk('local')->path('')]));
    $file = storedFile(['disk' => 'remote']);

    $this->actingAs(ownerOf($file))->get(route('frontend.downloads.download', $file->id))->assertDownload();
});

it('buys a file and goes back to the page', function (): void {
    $user = pilotWith(1000);
    $file = storedFile();

    $this->actingAs($user)
        ->from(route('frontend.downloads.index'))
        ->post(route('frontend.downloads.purchase', $file->id), ['price' => 800])
        ->assertRedirect(route('frontend.downloads.index'));

    expect(Purchase::sole()->only('user_id', 'item_id', 'amount'))->toBe(['user_id' => $user->id, 'item_id' => $file->id, 'amount' => 800])
        ->and(session('flash_notification')->first()->level)->toBe('success');
});

it('does not buy', function (int $balance, array $data, string $message): void {
    $file = storedFile();

    $this->actingAs(pilotWith($balance))
        ->from(route('frontend.downloads.index'))
        ->post(route('frontend.downloads.purchase', $file->id), $data)
        ->assertRedirect(route('frontend.downloads.index'));

    expect(Purchase::count())->toBe(0)
        ->and(session('flash_notification')->first()->message)->toBe(__($message));
})->with([
    'at an old price'   => [1000, ['price' => 700], 'downloads.price_changed'],
    'without the money' => [100, ['price' => 800], 'downloads.too_expensive'],
]);

it('needs a price to buy', function (): void {
    $this->actingAs(pilotWith(1000))
        ->post(route('frontend.downloads.purchase', storedFile()->id))
        ->assertSessionHasErrors('price');
});

it('does not sell to guests', function (): void {
    $this->post(route('frontend.downloads.purchase', storedFile()->id), ['price' => 800])->assertRedirect();
    expect(Purchase::count())->toBe(0);
});

it('keeps free public files open to guests', function (): void {
    $this->get(route('frontend.downloads.download', storedFile(['price' => null, 'public' => true])->id))->assertDownload();
});
