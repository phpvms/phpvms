<?php

declare(strict_types=1);

use App\Models\News;
use App\Models\User;
use Laravel\Passport\ClientRepository;

it('returns only published public news to guests', function (): void {
    $public = News::factory()->create(['subject' => 'PUBLIC-API', 'public' => true, 'published_at' => now()->subMinute()]);
    News::factory()->create(['subject' => 'PRIVATE-API', 'public' => false, 'published_at' => now()->subMinute()]);
    News::factory()->create(['subject' => 'DRAFT-API', 'public' => true, 'published_at' => null]);
    News::factory()->create(['subject' => 'SCHEDULED-API', 'public' => true, 'published_at' => now()->addHour()]);

    $response = $this->get('/api/news');

    $response->assertOk()->assertJsonCount(1, 'data');

    expect($response->json('data.0.id'))->toBe($public->id);
});

it('includes published private news for a legacy api key', function (): void {
    $public = News::factory()->create(['subject' => 'PUBLIC-API', 'public' => true, 'published_at' => now()->subMinute()]);
    $private = News::factory()->create(['subject' => 'PRIVATE-API', 'public' => false, 'published_at' => now()->subMinute()]);
    News::factory()->create(['subject' => 'DRAFT-API', 'public' => false, 'published_at' => null]);
    News::factory()->create(['subject' => 'SCHEDULED-API', 'public' => false, 'published_at' => now()->addHour()]);

    apiAs(User::factory()->create());

    $response = $this->get('/api/news');

    $response->assertOk()->assertJsonCount(2, 'data');

    expect(collect($response->json('data'))->pluck('id')->all())->toEqualCanonicalizing([$public->id, $private->id]);
});

it('includes published private news for a passport token', function (): void {
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $privateKey);
    config([
        'passport.private_key' => $privateKey,
        'passport.public_key'  => openssl_pkey_get_details($key)['key'],
    ]);
    app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client');

    $user = User::factory()->create();
    $token = $user->createToken('test', ['*'])->accessToken;

    $public = News::factory()->create(['public' => true, 'published_at' => now()->subMinute()]);
    $private = News::factory()->create(['public' => false, 'published_at' => now()->subMinute()]);
    $draft = News::factory()->create(['public' => false, 'published_at' => null]);

    $response = $this->withHeader('Authorization', 'Bearer '.$token)->get('/api/news');

    $response->assertOk()->assertJsonCount(2, 'data');

    expect(collect($response->json('data'))->pluck('id')->all())->toEqualCanonicalizing([$public->id, $private->id])
        ->and(collect($response->json('data'))->pluck('id')->all())->not->toContain($draft->id);
});

it('treats an invalid api key on the public news endpoint as a guest', function (): void {
    $public = News::factory()->create(['public' => true, 'published_at' => now()->subMinute()]);
    News::factory()->create(['public' => false, 'published_at' => now()->subMinute()]);

    $response = $this->withHeader('Authorization', 'not-a-real-key')->get('/api/news');

    $response->assertOk()->assertJsonCount(1, 'data');

    expect($response->json('data.0.id'))->toBe($public->id);
});

it('does not expose the announcement flag', function (): void {
    News::factory()->create();

    expect($this->get('/api/news')->json('data.0'))->toHaveKey('subject')->not->toHaveKey('notify_on_publish');
});
