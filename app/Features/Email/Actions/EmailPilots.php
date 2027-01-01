<?php

declare(strict_types=1);

namespace App\Features\Email\Actions;

use App\Enums\UserState;
use App\Models\User;
use App\Notifications\Messages\StaffMessage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/**
 * Emails a message written by staff to the pilots they chose, one mail each, so
 * no pilot sees another's address.
 */
final readonly class EmailPilots
{
    public function __construct(private NotifyUsers $notifyUsers) {}

    /**
     * Who gets the message: those who opted in, unless $includeOptedOut, as for
     * a message written to one pilot.
     *
     * @param  Collection<int, User> $pilots
     * @return Collection<int, User>
     */
    public function recipients(Collection $pilots, bool $includeOptedOut = false): Collection
    {
        return $pilots
            ->reject(fn (User $pilot): bool => $pilot->isDeletedAccount())
            ->filter(fn (User $pilot): bool => $includeOptedOut || $pilot->opt_in === true)
            ->values();
    }

    /**
     * How many of the pilots would be skipped for not opting in. Counted in the
     * database, as the selection can be every pilot.
     *
     * @param Builder<User> $pilots
     */
    public function countOptedOut(Builder $pilots): int
    {
        return $pilots->clone()
            ->whereNull('users.deleted_at')
            ->where(fn (Builder $query): Builder => $query->whereNull('users.state')->orWhere('users.state', '!=', UserState::DELETED))
            ->where(fn (Builder $query): Builder => $query->whereNull('users.opt_in')->orWhere('users.opt_in', false))
            ->count();
    }

    /**
     * @param  Collection<int, User>                       $pilots
     * @return array{sent: int, skipped: int, failed: int}
     */
    public function handle(User $sender, Collection $pilots, string $subject, string $body, bool $includeOptedOut = false): array
    {
        $recipients = $this->recipients($pilots, $includeOptedOut);
        $skipped = $pilots->count() - $recipients->count();

        if ($recipients->isEmpty()) {
            return ['sent' => 0, 'skipped' => $skipped, 'failed' => 0];
        }

        $sent = $this->notifyUsers->handle(
            $recipients,
            new StaffMessage($subject, $body),
            leaveToCron: $recipients->count() > 1,
        );

        // The address stays out: more staff can read the activity log than the users list
        foreach ($sent as $pilot) {
            activity()
                ->causedBy($sender)
                ->performedOn($pilot)
                ->event('emailed')
                ->withProperties(['attributes' => ['subject' => $subject]])
                ->log('emailed');
        }

        return ['sent' => $sent->count(), 'skipped' => $skipped, 'failed' => $recipients->count() - $sent->count()];
    }
}
