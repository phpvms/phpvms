<?php

declare(strict_types=1);

use GuzzleHttp\Client as GuzzleClient;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Mail\Transport\ResendTransport;
use Illuminate\Support\Facades\Mail;
use Resend\Client;
use Resend\Transporters\HttpTransporter;
use Resend\ValueObjects\ApiKey;
use Resend\ValueObjects\Transporter\BaseUri;
use Resend\ValueObjects\Transporter\Headers;

it('builds the resend mailer and sends a mail to the Resend API', function (): void {
    config(['services.resend.key' => 're_fake']);
    $mailer = Mail::mailer('resend');

    // The SDK creates its own Guzzle client, so Http::fake() cannot intercept it.
    $http = new MockHandler([new Response(200, ['Content-Type' => 'application/json'], '{"id":"fake-id"}')]);
    $mailer->setSymfonyTransport(new ResendTransport(new Client(new HttpTransporter(
        new GuzzleClient(['handler' => HandlerStack::create($http)]),
        BaseUri::from('api.resend.com'),
        Headers::withAuthorization(ApiKey::from('re_fake')),
    ))));

    $sent = $mailer->raw('hello', fn ($message) => $message->to('pilot@example.test')->subject('Test'));

    $request = $http->getLastRequest();

    expect($sent->getMessageId())->toBe('fake-id')
        ->and((string) $request->getUri())->toBe('https://api.resend.com/emails')
        ->and(json_decode((string) $request->getBody(), true))->toMatchArray([
            'to'      => ['pilot@example.test'],
            'subject' => 'Test',
            'text'    => 'hello',
        ]);
});
