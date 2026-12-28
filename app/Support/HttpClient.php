<?php

declare(strict_types=1);

namespace App\Support;

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Exception\GuzzleException;
use GuzzleHttp\Exception\InvalidArgumentException;
use GuzzleHttp\RequestOptions;

/**
 * Helper for HTTP stuff
 */
class HttpClient
{
    /**
     * Seconds a request may take in total, unless the caller passes its own
     * `timeout`. connect_timeout alone only bounds the handshake: a server that
     * accepts the connection and then answers slowly held the caller for as
     * long as it liked (Guzzle's default is no limit), e.g. a page waiting on
     * a METAR lookup. Downloads (download()) are left unbounded.
     */
    private const int TIMEOUT = 5;

    public function __construct(private readonly GuzzleClient $httpClient) {}

    /**
     * Download a URI. If a file is given, it will save the downloaded
     * content into that file
     *
     *
     * @return string
     *
     * @throws GuzzleException
     */
    public function get(string $uri, array $opts = []): mixed
    {
        $opts = array_merge([
            'connect_timeout' => 2, // wait two seconds by default
            'timeout'         => self::TIMEOUT,
        ], $opts);

        $response = $this->httpClient->request('GET', $uri, $opts);

        $body = $response->getBody()->getContents();
        $content_type = $response->getHeaderLine('content-type');
        if (str_contains($content_type, 'application/json')) {
            return $this->decodeJson($body, true);
        }

        return $body;
    }

    /**
     * @throws GuzzleException
     */
    public function post(string $uri, mixed $body, array $opts = []): mixed
    {
        $opts = array_merge([
            'connect_timeout'    => 2,
            'timeout'            => self::TIMEOUT,
            RequestOptions::JSON => $body,
        ], $opts);

        $response = $this->httpClient->post($uri, $opts);
        $content_type = $response->getHeaderLine('content-type');
        $content = $response->getBody()->getContents();

        if (str_contains($content_type, 'application/json')) {
            return $this->decodeJson($content, true);
        }

        return $content;
    }

    /**
     * @throws GuzzleException
     */
    public function form_post(string $uri, array $body, array $opts = []): mixed
    {
        $opts = array_merge([
            'connect_timeout' => 2,
            'timeout'         => self::TIMEOUT,
            'form_params'     => $body,
        ], $opts);

        $response = $this->httpClient->request('POST', $uri, $opts);
        $content_type = $response->getHeaderLine('content-type');
        $content = $response->getBody()->getContents();

        if (str_contains($content_type, 'application/json')) {
            return $this->decodeJson($content, true);
        }

        return $content;
    }

    /**
     * Download a file to a given path
     *
     *
     * @return string
     */
    public function download(string $uri, ?string $local_path): mixed
    {
        $opts = [];
        if ($local_path !== null) {
            $opts['sink'] = $local_path;
        }

        $response = $this->httpClient->request('GET', $uri, $opts);

        $body = $response->getBody()->getContents();
        $content_type = $response->getHeaderLine('content-type');

        if (str_contains($content_type, 'application/json')) {
            return $this->decodeJson($body);
        }

        return $body;
    }

    /**
     * Decode a JSON body. Guzzle's own json_decode() helper is deprecated and
     * goes away in Guzzle 8; this keeps its behaviour, including the exception
     * callers already see for a body that isn't valid JSON.
     *
     * @throws InvalidArgumentException
     */
    private function decodeJson(string $json, bool $assoc = false): mixed
    {
        $data = json_decode($json, $assoc);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidArgumentException('json_decode error: '.json_last_error_msg());
        }

        return $data;
    }
}
