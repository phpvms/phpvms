<?php

declare(strict_types=1);

use App\Models\User;
use App\Notifications\Messages\UserRegistered;
use App\Support\Branding;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;
use Symfony\Component\Mime\Email;

function lastMail(): Email
{
    $transport = app('mailer')->getSymfonyTransport();

    return $transport instanceof ArrayTransport
        ? $transport->messages()->last()->getOriginalMessage()
        : throw new RuntimeException('These tests read the array mailer.');
}

beforeEach(function (): void {
    fakeAssetDisks();
    config(['app.name' => 'TheAppName', 'mail.from.name' => 'TheAppName']);
});

test('mails carry the airline name, logo and colour', function (string $notification): void {
    setting_save('general.site_name', 'Acme Air');
    setting_save('branding.brand_color', '#aa0000');
    app(Branding::class)->store(Branding::KEY_LOGO, file_get_contents(public_path('assets/img/favicon.png')));

    $user = User::factory()->create();
    $user->notify($notification === VerifyEmail::class ? new VerifyEmail() : new $notification($user));

    $mail = lastMail();
    expect($mail->getFrom()[0]->getName())->toBe('Acme Air')
        ->and($mail->getHtmlBody())->toContain(app(Branding::class)->mailLogo(), 'alt="Acme Air"', '#aa0000')->not->toContain('TheAppName')
        ->and($mail->getTextBody())->toContain('Acme Air')->not->toContain('TheAppName');
})->with([VerifyEmail::class, UserRegistered::class]);

test('without a logo there is no image, and a chosen sender name stays', function (): void {
    setting_save('general.site_name', 'Acme Air');
    config(['mail.from.name' => 'Acme Operations']);

    User::factory()->create()->notify(new VerifyEmail());

    expect(lastMail()->getHtmlBody())->not->toContain('<img')
        ->and(lastMail()->getFrom()[0]->getName())->toBe('Acme Operations');
});

test('a queue worker sends the branding of now, not of its first job', function (): void {
    config(['queue.default' => 'database']);
    $user = User::factory()->create();

    foreach (['Acme Air', 'Zulu Wings'] as $name) {
        setting_save('general.site_name', $name);
        $user->notify(new UserRegistered($user));
        Artisan::call('queue:work', ['--once' => true]);

        expect(lastMail()->getFrom()[0]->getName())->toBe($name)
            ->and(lastMail()->getHtmlBody())->toContain($name);
    }
});

test('a mail view left behind in the seven theme does not win over the core layout', function (): void {
    $folder = themes_path('seven/vendor');
    $existed = File::isDirectory($folder);
    File::ensureDirectoryExists($folder.'/mail/html');
    File::put($folder.'/mail/html/header.blade.php', '<tr><td>OLD 7.x HEADER</td></tr>');

    try {
        User::factory()->create()->notify(new VerifyEmail());

        expect(lastMail()->getHtmlBody())->not->toContain('OLD 7.x HEADER');
    } finally {
        $existed ? File::delete($folder.'/mail/html/header.blade.php') : File::deleteDirectory($folder);
    }
});
