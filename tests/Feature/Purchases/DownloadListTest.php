<?php

declare(strict_types=1);

use App\Models\Airline;
use App\Models\Airport;
use App\Models\File;
use App\Models\Purchase;
use App\Models\User;
use Igaster\LaravelTheme\Facades\Theme;
use Illuminate\Support\Facades\DB;
use Illuminate\Testing\TestResponse;

require_once __DIR__.'/Support.php';
require_once __DIR__.'/../Airside/Support.php';

dataset('themes', ['seven', 'airside']);

function useTheme(string $theme): void
{
    if ($theme === 'airside') {
        useAirside();

        return;
    }

    updateSetting('general.theme', 'seven');
    Theme::set('seven');
}

function downloadsPage(User $user): TestResponse
{
    return test()->actingAs($user)->get(route('frontend.downloads.index'))->assertOk();
}

it('offers a file the pilot can afford', function (string $theme): void {
    useTheme($theme);
    $file = pricedFile(80000, ['name' => 'Retro livery']);

    downloadsPage(pilotWith(124000))
        ->assertSee('Retro livery')
        ->assertSee('$800.00')->assertSee('$440.00')->assertSeeHtml('action="'.route('frontend.downloads.purchase', $file->id).'"')->assertSeeHtml('name="price" value="80000"')->assertDontSeeHtml('href="'.route('frontend.downloads.download', $file->id).'"');
})->with('themes');

it('shows how much more a pilot has to earn', function (string $theme): void {
    useTheme($theme);
    $file = pricedFile(500000);

    downloadsPage(pilotWith(124000))
        ->assertSee('$5,000.00')
        ->assertSee(__('downloads.to_go', ['amount' => '$3,760.00']))
        ->assertDontSee(route('frontend.downloads.purchase', $file->id));
})->with('themes');

it('lets the owner download', function (string $theme): void {
    useTheme($theme);
    $user = pilotWith(124000);
    $file = pricedFile(80000);
    Purchase::factory()->create(['user_id' => $user->id, 'item_id' => $file->id]);

    downloadsPage($user)->assertSee(__('downloads.owned'))->assertSeeHtml('href="'.route('frontend.downloads.download', $file->id).'"')
        ->assertDontSee(route('frontend.downloads.purchase', $file->id));
})->with('themes');

it('shows the balance only when something has a price', function (string $theme): void {
    useTheme($theme);
    $user = pilotWith(124000);
    $file = pricedFile(80000);
    $line = __('downloads.balance', ['balance' => '$1,240.00']);

    expect(substr_count((string) downloadsPage($user)->getContent(), (string) $line))->toBe(1);

    $file->update(['price' => null]);
    downloadsPage($user)->assertDontSee($line)->assertSee(route('frontend.downloads.download', $file->id));
})->with('themes');

it('hides the address of an external file until it is bought', function (string $theme): void {
    useTheme($theme);
    $user = pilotWith(124000);
    $file = pricedFile(80000, ['disk' => null, 'path' => 'https://files.example.com/livery.zip']);

    downloadsPage($user)->assertSee($file->name)->assertDontSee('files.example.com');
})->with('themes');

it('sells from the airport page too', function (string $theme): void {
    useTheme($theme);
    $airport = Airport::factory()->create();
    $file = pricedFile(80000, ['ref_model_type' => Airport::class, 'ref_model_id' => $airport->id]);

    $this->actingAs(pilotWith(124000))
        ->get(route('frontend.airports.show', $airport->id))
        ->assertOk()
        ->assertSee(route('frontend.downloads.purchase', $file->id))
        ->assertSee(__('downloads.balance', ['balance' => '$1,240.00']));
})->with('themes');

it('needs no more queries for more files', function (string $theme): void {
    useTheme($theme);
    $user = pilotWith(124000);
    $airline = Airline::factory()->create();
    $count = function () use ($user): int {
        DB::flushQueryLog();
        DB::enableQueryLog();
        downloadsPage($user);

        return count(DB::getQueryLog());
    };

    pricedFile(80000, ['ref_model_id' => $airline->id]);
    downloadsPage($user); // warms the caches
    $one = $count();

    File::factory()->count(9)->create(['price' => 80000, 'ref_model_type' => Airline::class, 'ref_model_id' => $airline->id]);
    expect($count())->toBe($one);
})->with('themes');

it('puts the airside balance in an element, as the title row hides bare text', function (): void {
    useTheme('airside');
    pricedFile(80000);

    downloadsPage(pilotWith(124000))->assertSeeHtml('<span class="vms-downloads-balance">');
});

it('does not give a paid address to older themes', function (): void {
    $file = pricedFile(80000, ['disk' => null, 'path' => 'https://files.example.com/livery.zip']);

    expect($file->url)->toBe(route('frontend.downloads.download', $file->id))
        ->and($file->is_external_file)->toBeFalse();
});

it('warns the owner that a bought link leaves the site', function (): void {
    useTheme('seven');
    $user = pilotWith(0);
    $file = pricedFile(80000, ['disk' => null, 'path' => 'https://files.example.com/livery.zip']);
    Purchase::factory()->create(['user_id' => $user->id, 'item_id' => $file->id]);

    downloadsPage($user)->assertSeeHtml('data-external-redirect="https://files.example.com/livery.zip"');
});
