<?php

declare(strict_types=1);

use App\Models\Pirep;
use App\Models\PirepComment;
use App\Models\User;
use Laravel\Passport\ClientRepository;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $this->pilot = User::factory()->create();
    $this->pirep = Pirep::factory()->create(['user_id' => $this->pilot->id]);

    foreach ([$this->pilot->id => 'ACARS note', User::factory()->create()->id => 'Staff remark'] as $userId => $text) {
        PirepComment::create(['pirep_id' => $this->pirep->id, 'user_id' => $userId, 'comment' => $text]);
    }

    $this->show = '/api/pireps/'.$this->pirep->id;
    $this->list = $this->show.'/comments';
});

function userAllowedTo(string $permission): User
{
    Permission::firstOrCreate(['name' => $permission, 'guard_name' => 'web']);
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    return $user;
}

it('gives the comments to the pilot who flew it and to staff who may edit PIREPs', function (string $who): void {
    apiAs($who === 'pilot' ? $this->pilot : userAllowedTo('edit:pirep'));

    foreach ([$this->get($this->show)->json('data.comments'), $this->get($this->list)->json('data')] as $comments) {
        expect(array_column($comments, 'comment'))->toEqualCanonicalizing(['ACARS note', 'Staff remark']);
    }
})->with(['pilot', 'editor']);

it('keeps them from other pilots and from staff who may only look', function (string $who): void {
    apiAs($who === 'another pilot' ? User::factory()->create() : userAllowedTo('view:pirep'));

    $this->get($this->show)->assertOk()->assertJsonPath('data.comments', [])
        ->assertDontSee('ACARS note')->assertDontSee('Staff remark');
    $this->get($this->list)->assertForbidden()->assertDontSee('Staff remark');
})->with(['another pilot', 'viewer']);

it('shows a guest the PIREP without its comments', function (): void {
    $this->get($this->show)->assertOk()->assertJsonPath('data.id', $this->pirep->id)->assertJsonPath('data.comments', [])
        ->assertDontSee('ACARS note')->assertDontSee('Staff remark');
    $this->get($this->list)->assertUnauthorized();
});

it('knows the pilot by a Passport token on the public PIREP route', function (): void {
    $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
    openssl_pkey_export($key, $privateKey);
    config(['passport.private_key' => $privateKey, 'passport.public_key' => openssl_pkey_get_details($key)['key']]);
    app(ClientRepository::class)->createPersonalAccessGrantClient('Test Personal Access Client');
    $token = $this->pilot->createToken('test', ['pireps:read'])->accessToken;

    $this->withHeader('Authorization', 'Bearer '.$token)->get($this->show)->assertOk()->assertJsonCount(2, 'data.comments');
});
