<?php

declare(strict_types=1);

use App\Contracts\Metar as MetarProvider;
use App\Services\Metar\AviationWeather;
use App\Support\HttpClient;
use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\ConnectException;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Request;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/*
 * Only a report was cached. An airport without a METAR or TAF (many small
 * fields have no station) was asked again on every page that showed its
 * weather, and the page waited for the answer each time. An empty answer is
 * now cached too, for less time than a report. A request that fails is still
 * not cached, so the weather comes back as soon as the provider does.
 */

beforeEach(function (): void {
    Cache::flush();
});

/** A provider answering $answers in turn ('' for no report, a Throwable to fail), counting the calls. */
final class CountingMetarProvider extends MetarProvider
{
    public int $calls = 0;

    /** @param list<string|Throwable> $answers */
    public function __construct(private readonly array $answers) {}

    protected function get_metar($icao): string
    {
        return $this->answer();
    }

    protected function get_taf($icao): string
    {
        return $this->answer();
    }

    private function answer(): string
    {
        $answer = $this->answers[min($this->calls++, count($this->answers) - 1)];
        if ($answer instanceof Throwable) {
            throw $answer;
        }

        return $answer;
    }
}

it('asks once for a METAR that is there', function (): void {
    $provider = new CountingMetarProvider(['LSGG 311050Z 24008KT CAVOK 12/05 Q1021']);

    expect($provider->metar('LSGG'))->toStartWith('LSGG')
        ->and($provider->metar('LSGG'))->toStartWith('LSGG')
        ->and($provider->calls)->toBe(1);
});

it('remembers that a station has no METAR', function (): void {
    $provider = new CountingMetarProvider(['']);

    expect($provider->metar('LSGP'))->toBe('')
        ->and($provider->metar('LSGP'))->toBe('')
        ->and($provider->calls)->toBe(1);
});

it('remembers that a station has no TAF', function (): void {
    $provider = new CountingMetarProvider(['']);

    $provider->taf('LSGP');
    $provider->taf('LSGP');

    expect($provider->calls)->toBe(1);
});

it('asks again for a missing report sooner than for a report', function (): void {
    $provider = new CountingMetarProvider(['', 'LSGP 311050Z 24008KT CAVOK 12/05 Q1021']);
    $provider->metar('LSGP');

    $this->travel(config('cache.keys.METAR_WEATHER_LOOKUP.missing_time') + 1)->seconds();

    expect($provider->metar('LSGP'))->toStartWith('LSGP')
        ->and($provider->calls)->toBe(2);
});

it('does not remember a request that failed', function (): void {
    $provider = new CountingMetarProvider([new RuntimeException('timed out'), 'LSGG 311050Z 24008KT CAVOK 12/05 Q1021']);

    expect($provider->metar('LSGG'))->toBe('')
        ->and($provider->metar('LSGG'))->toStartWith('LSGG')
        ->and($provider->calls)->toBe(2);
});

it('does not remember an AviationWeather request that failed', function (): void {
    $failure = fn (): ConnectException => new ConnectException('connection refused', new Request('GET', 'https://aviationweather.gov'));
    $handler = new MockHandler([$failure(), $failure()]);
    $provider = new AviationWeather(new HttpClient(new GuzzleClient(['handler' => HandlerStack::create($handler)])));

    expect($provider->metar('LSGG'))->toBe('')
        ->and($provider->metar('LSGG'))->toBe('')
        // Both asked the provider: the failure was not cached as "no report".
        ->and($handler->count())->toBe(0);
});

/*
 * A weather provider that cannot be reached, or answers with an error, is an
 * outage outside phpVMS: the page shows no report, so it is a warning. Any other
 * failure is a bug in the provider and stays an error.
 */

it('logs a weather provider that cannot be reached as a warning', function (string $report): void {
    Log::spy();
    $failure = new ConnectException('Operation timed out', new Request('GET', 'https://aviationweather.gov'));
    $provider = new CountingMetarProvider([$failure]);

    expect($provider->{$report}('LFPG'))->toBe('');

    Log::shouldHaveReceived('warning')->once()->withArgs(fn (string $message): bool => str_contains($message, 'Operation timed out'));
    Log::shouldNotHaveReceived('error');
})->with(['METAR' => 'metar', 'TAF' => 'taf']);

it('logs a weather provider answering with an error status as a warning', function (string $report): void {
    Log::spy();
    $handler = new MockHandler([new Response(503)]);
    $provider = new AviationWeather(new HttpClient(new GuzzleClient(['handler' => HandlerStack::create($handler)])));

    expect($provider->{$report}('LFPG'))->toBe('');

    Log::shouldHaveReceived('warning')->once();
    Log::shouldNotHaveReceived('error');
})->with(['METAR' => 'metar', 'TAF' => 'taf']);

it('still logs any other weather provider failure as an error', function (string $report): void {
    Log::spy();
    $provider = new CountingMetarProvider([new RuntimeException('Undefined array key 0')]);

    expect($provider->{$report}('LFPG'))->toBe('');

    Log::shouldHaveReceived('error')->once()->withArgs(fn (string $message): bool => str_contains($message, 'Undefined array key 0'));
    Log::shouldNotHaveReceived('warning');
})->with(['METAR' => 'metar', 'TAF' => 'taf']);
