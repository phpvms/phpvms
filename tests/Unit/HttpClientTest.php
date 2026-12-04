<?php

declare(strict_types=1);

use App\Support\HttpClient;
use GuzzleHttp\Client;
use GuzzleHttp\Exception\InvalidArgumentException;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\FulfilledPromise;
use GuzzleHttp\Psr7\Response;
use Psr\Http\Message\RequestInterface;

/**
 * connect_timeout alone only bounds the handshake: a server that accepted the
 * connection and then answered slowly held the request for as long as it liked.
 */
function httpClientRecordingOptions(array &$seen): HttpClient
{
    $handler = function (RequestInterface $request, array $options) use (&$seen): FulfilledPromise {
        $seen[] = $options;

        return new FulfilledPromise(new Response(200, ['Content-Type' => 'text/plain'], 'ok'));
    };

    return new HttpClient(new Client(['handler' => HandlerStack::create($handler)]));
}

it('bounds every request by a total timeout', function (): void {
    $seen = [];
    $client = httpClientRecordingOptions($seen);

    $client->get('https://example.test/metar');
    $client->post('https://example.test/json', ['a' => 1]);
    $client->form_post('https://example.test/form', ['a' => 1]);

    expect($seen)->toHaveCount(3);
    foreach ($seen as $options) {
        expect($options['timeout'] ?? 0)->toBeGreaterThan(0)
            ->and($options['connect_timeout'])->toBe(2);
    }
});

it('lets the caller choose its own timeout', function (): void {
    $seen = [];
    httpClientRecordingOptions($seen)->get('https://example.test/slow', ['timeout' => 30]);

    expect($seen[0]['timeout'])->toBe(30);
});

function httpClientReturning(string $contentType, string $body): HttpClient
{
    $handler = fn (RequestInterface $request, array $options): FulfilledPromise => new FulfilledPromise(
        new Response(200, ['Content-Type' => $contentType], $body)
    );

    return new HttpClient(new Client(['handler' => HandlerStack::create($handler)]));
}

it('decodes a JSON response into an array', function (): void {
    $client = httpClientReturning('application/json; charset=utf-8', '{"icao":"KJFK","runways":[4,13]}');

    $expected = ['icao' => 'KJFK', 'runways' => [4, 13]];

    expect($client->get('https://example.test/airport'))->toBe($expected)
        ->and($client->post('https://example.test/airport', []))->toBe($expected)
        ->and($client->form_post('https://example.test/airport', []))->toBe($expected);
});

it('decodes a downloaded JSON response into an object', function (): void {
    $client = httpClientReturning('application/json', '{"icao":"KJFK"}');

    expect($client->download('https://example.test/airport', null))->toEqual((object) ['icao' => 'KJFK']);
});

it('leaves a non-JSON response untouched', function (): void {
    expect(httpClientReturning('text/plain', '{"icao":"KJFK"}')->get('https://example.test/metar'))
        ->toBe('{"icao":"KJFK"}');
});

it('rejects a JSON response that does not parse', function (): void {
    httpClientReturning('application/json', '{"icao":')->get('https://example.test/airport');
})->throws(InvalidArgumentException::class, 'json_decode error');
