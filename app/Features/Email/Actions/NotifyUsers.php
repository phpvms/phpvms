<?php

declare(strict_types=1);

namespace App\Features\Email\Actions;

use App\Contracts\Notification;
use App\Listeners\NotificationsSubscriber;
use App\Models\User;
use App\Services\CronService;
use App\Services\EmailFailureReporter;
use Illuminate\Support\Collection;
use Throwable;

/**
 * Sends each user their own copy of a notification. One that fails is reported
 * and does not stop the rest.
 */
final readonly class NotifyUsers
{
    public function __construct(
        private CronService $cron,
        private EmailFailureReporter $emailFailureReporter,
    ) {}

    /**
     * @param  Collection<int, User> $users
     * @param  bool                  $leaveToCron without a queue, let the cron send it
     * @return Collection<int, User> those it was sent to or queued for
     */
    public function handle(Collection $users, Notification $notification, bool $leaveToCron = true): Collection
    {
        // With no queue, a mail to every pilot would hold the page open. Cron sends them instead.
        if ($leaveToCron && config('queue.default') === 'sync' && !$this->cron->cronProblemExists()) {
            $notification = (clone $notification)->onConnection('database')->onQueue(NotificationsSubscriber::MASS_MAIL_QUEUE);
        }

        $sent = new Collection();

        foreach ($users as $user) {
            try {
                $user->notify($notification);
                $sent->push($user);
            } catch (Throwable $throwable) {
                $this->emailFailureReporter->report($throwable, $user->email);
            }
        }

        return $sent;
    }
}
