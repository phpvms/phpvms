<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Actions;

use App\Features\ActivityFeed\Models\FeedEntry;
use App\Features\ActivityFeed\Models\FeedListener;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * Write one feed entry. A second call with the same listener, subject and
 * occurrence returns the entry already written, so an event delivered twice
 * never doubles an entry. A listener switched off in admin writes nothing.
 */
final class RecordEntry
{
    /**
     * @param (Closure(): array<string, mixed>)|array<string, mixed>|null $data       snapshot of what the entry shows, for subjects that may be
     *                                                                                deleted; a closure is read inside the guard
     * @param string                                                      $occurrence tells repeats of one event on one subject apart; '' means once per subject
     */
    public function handle(string $listener, Model $subject, int $userId, Closure|array|null $data = null, string $occurrence = ''): ?FeedEntry
    {
        // The feed must never fail the action that fired the event. The
        // savepoint keeps a failed write from aborting an outer Postgres transaction.
        try {
            if (!FeedListener::isOn($listener)) {
                return null;
            }

            return DB::transaction(fn (): FeedEntry => FeedEntry::query()->createOrFirst(
                [
                    'listener'     => $listener,
                    'subject_type' => FeedEntry::typeFor($subject),
                    'subject_id'   => (string) $subject->getKey(),
                    'occurrence'   => $occurrence,
                ],
                [
                    'user_id' => $userId,
                    'data'    => value($data),
                ],
            ));
        } catch (Throwable $throwable) {
            report($throwable);

            return null;
        }
    }
}
