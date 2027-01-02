<?php

declare(strict_types=1);

use App\Enums\UserState;
use App\Features\Email\Actions\EmailPilots;
use App\Listeners\NotificationsSubscriber;
use App\Models\User;
use App\Services\CronService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Mail\Transport\ArrayTransport;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;
use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;

/** @return list<Email> */
function pilotMails(): array
{
    $transport = app('mailer')->getSymfonyTransport();
    assert($transport instanceof ArrayTransport);

    return $transport->messages()
        ->map(fn ($sent): Email => $sent->getOriginalMessage())->values()->all();
}

/** @return list<string> */
function pilotMailRecipients(): array
{
    return collect(pilotMails())
        ->flatMap(fn (Email $mail): array => array_map(fn (Address $to): string => $to->getAddress(), $mail->getTo()))
        ->sort()->values()->all();
}

/** @param array<int, User> $pilots */
function emailPilots(array $pilots, string $body = '<p>Hello</p>', bool $includeOptedOut = false): array
{
    return app(EmailPilots::class)->handle(
        User::factory()->create(),
        new Collection($pilots),
        'Crew meeting',
        $body,
        $includeOptedOut,
    );
}

it('sends each pilot a separate mail that names nobody else', function (): void {
    $pilots = User::factory()->count(3)->create(['opt_in' => true]);

    expect(emailPilots($pilots->all()))->toBe(['sent' => 3, 'skipped' => 0, 'failed' => 0])
        ->and(pilotMailRecipients())->toBe($pilots->pluck('email')->sort()->values()->all());

    foreach (pilotMails() as $mail) {
        $own = $mail->getTo()[0]->getAddress();

        expect($mail->getTo())->toHaveCount(1)
            ->and($mail->getCc())->toBeEmpty()
            ->and($mail->getBcc())->toBeEmpty()
            ->and($mail->getSubject())->toBe('Crew meeting')
            ->and($mail->toString())->toContain('Hello')
            ->not->toContain(...$pilots->pluck('email')->reject($own)->all());
    }
});

it('skips pilots who did not opt in, unless told to include them', function (bool $include, int $sent): void {
    $pilots = [
        User::factory()->create(['opt_in' => true]),
        User::factory()->create(['opt_in' => false]),
        User::factory()->create(['opt_in' => null]),
    ];

    expect(emailPilots($pilots, includeOptedOut: $include))->toBe(['sent' => $sent, 'skipped' => 3 - $sent, 'failed' => 0])
        ->and(pilotMails())->toHaveCount($sent);
})->with(['skipped' => [false, 1], 'included' => [true, 3]]);

it('never emails a deleted account, and still honours the opt-out of the other pilot', function (): void {
    $trashed = User::factory()->create(['opt_in' => true]);
    $trashed->delete();

    $deleted = User::factory()->create(['opt_in' => true, 'state' => UserState::DELETED]);
    $optedOut = User::factory()->create(['opt_in' => false]);

    expect(emailPilots([$trashed], includeOptedOut: true)['sent'])->toBe(0)
        ->and(emailPilots([$deleted, $optedOut]))->toBe(['sent' => 0, 'skipped' => 2, 'failed' => 0])
        ->and(pilotMails())->toBeEmpty();
});

it('does not deliver a queued message to an account deleted since', function (array $deletion): void {
    config(['queue.default' => 'database']);
    $pilots = User::factory()->count(2)->create(['opt_in' => true]);
    emailPilots($pilots->all());

    $pilots[0]->forceFill($deletion)->save();
    // One job per run: a worker over its memory limit, as late in a full test run, stops after one
    $pilots->each(fn () => Artisan::call('queue:work', ['--once' => true]));

    expect(pilotMailRecipients())->toBe([$pilots[1]->email])
        ->and(DB::table('jobs')->count())->toBe(0)
        ->and(DB::table('failed_jobs')->count())->toBe(0);
})->with(['state' => [['state' => UserState::DELETED]], 'trashed' => [['deleted_at' => '2026-01-01 00:00:00']]]);

it('counts the pilots who did not opt in, without deleted accounts', function (): void {
    User::factory()->create(['opt_in' => true]);
    User::factory()->create(['opt_in' => false]);
    User::factory()->create(['opt_in' => null]);
    User::factory()->create(['opt_in' => false, 'state' => UserState::DELETED]);
    User::factory()->create(['opt_in' => false])->delete();
    // The column is nullable
    DB::table('users')->where('id', User::factory()->create(['opt_in' => false])->id)->update(['state' => null]);

    expect(app(EmailPilots::class)->countOptedOut(User::withTrashed()))->toBe(3);
});

it('strips scripts from the message', function (): void {
    emailPilots([User::factory()->create(['opt_in' => true])], '<p>Hello <strong>crew</strong></p><script>alert(1)</script>');

    expect(pilotMails()[0]->getHtmlBody())->toContain('crew</strong>')->not->toContain('alert(1)');
});

it('keeps sending when one address fails', function (): void {
    $broken = User::factory()->create(['opt_in' => true, 'email' => 'not an address']);
    $fine = User::factory()->create(['opt_in' => true]);

    expect(emailPilots([$broken, $fine]))->toBe(['sent' => 1, 'skipped' => 0, 'failed' => 1])
        ->and(pilotMailRecipients())->toBe([$fine->email]);
});

it('records each emailed pilot without their address', function (): void {
    activity()->enableLogging();
    $broken = User::factory()->create(['opt_in' => true, 'email' => 'not an address']);
    $pilots = User::factory()->count(2)->create(['opt_in' => true]);

    emailPilots([$broken, ...$pilots->all()]);

    $activities = Activity::with('causer')->where('event', 'emailed')->orderBy('subject_id')->get();

    expect($activities->pluck('subject_id')->map(fn (string $id): int => (int) $id)->all())->toBe($pilots->modelKeys())
        ->and($activities[0]->subject_type)->toBe(User::class)
        ->and($activities[0]->causer)->toBeInstanceOf(User::class)
        ->and($activities[0]->changes['attributes'])->toBe(['subject' => 'Crew meeting'])
        ->and($activities->toJson())->not->toContain(...$pilots->pluck('email')->all());
});

it('leaves mail to several pilots to the cron on a site without a queue', function (): void {
    app(CronService::class)->updateLastRunTime();
    $pilots = User::factory()->count(2)->create(['opt_in' => true]);

    emailPilots($pilots->all());

    expect(DB::table('jobs')->where('queue', NotificationsSubscriber::MASS_MAIL_QUEUE)->count())->toBe(2)
        ->and(pilotMails())->toBeEmpty();

    emailPilots([$pilots[0]]);

    expect(pilotMails())->toHaveCount(1);
});
