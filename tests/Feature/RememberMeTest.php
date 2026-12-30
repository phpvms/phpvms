<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Auth;

require_once __DIR__.'/Airside/Support.php';

it('keeps a ticked sign-in after the session is gone', function (bool $ticked): void {
    $user = User::factory()->create();
    $cookie = Auth::guard('web')->getRecallerName();

    $response = $this->post('/login', ['email' => $user->email, 'password' => 'secret'] + ($ticked ? ['remember' => 'on'] : []));
    $remembered = $response->getCookie($cookie)?->getValue();

    $this->flushSession();
    Auth::forgetGuards();

    if ($remembered !== null) {
        $this->withCookie($cookie, $remembered);
    }

    $page = $this->get('/profile');
    $ticked ? $page->assertOk() : $page->assertRedirect('/login');
})->with(['ticked' => true, 'not ticked' => false]);

it('leaves the box ticked after a failed sign-in', function (string $theme): void {
    useAirside();
    updateSetting('general.theme', $theme);
    Theme::set($theme);

    $html = $this->followingRedirects()
        ->from('/login')
        ->post('/login', ['email' => 'nobody@example.com', 'password' => 'wrong', 'remember' => 'on'])
        ->getContent();

    expect($html)->toMatch('/<input\b(?=[^>]*\bname="remember")(?=[^>]*\schecked\b)[^>]*>/');
})->with(['airside', 'seven']);
