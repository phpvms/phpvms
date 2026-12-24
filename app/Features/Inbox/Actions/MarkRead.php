<?php

declare(strict_types=1);

namespace App\Features\Inbox\Actions;

use App\Features\Inbox\Inbox;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Notifications\DatabaseNotification;

final class MarkRead
{
    /**
     * @throws ModelNotFoundException when the notification is not this pilot's
     */
    public function handle(User $user, string $id): DatabaseNotification
    {
        $notification = Inbox::query($user)->findOrFail($id);
        $notification->markAsRead();

        return $notification;
    }
}
