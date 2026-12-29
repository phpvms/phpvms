<?php

declare(strict_types=1);

use App\Features\Themes\Support\ThemeViewFinder;
use App\Models\User;
use App\Notifications\Messages\UserRegistered;
use App\Support\Branding;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Mail\Transport\ArrayTransport;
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

test('a logo that cannot be converted is still stored, and the previous mail logo goes', function (): void {
    $branding = app(Branding::class);
    $branding->store(Branding::KEY_LOGO, file_get_contents(public_path('assets/img/favicon.png')));

    expect($branding->mailLogo())->not->toBeNull();

    // A PNG cut off after its header: still typed as PNG, but no driver can read it
    $branding->store(Branding::KEY_LOGO, substr(file_get_contents(public_path('assets/img/favicon.png')), 0, 60));

    expect($branding->hasLogo())->toBeTrue()
        ->and($branding->mailLogo())->toBeNull();
});

test('mail views in the seven theme are not searched', function (): void {
    // Its own finder, so no file goes into a real theme
    $finder = new ThemeViewFinder(app('files'), [themes_path('seven'), themes_path('custom')]);
    $finder->addNamespace('mail', resource_path('views/vendor/mail/html'));

    expect($finder->addThemeNamespacePaths('mail'))
        ->toContain(themes_path('custom').'/vendor/mail/html')
        ->not->toContain(themes_path('seven').'/vendor/mail/html');
});
