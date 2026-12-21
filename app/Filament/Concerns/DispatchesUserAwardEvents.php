<?php

declare(strict_types=1);

namespace App\Filament\Concerns;

use App\Events\AwardAwarded;
use App\Events\AwardRemoved;
use App\Models\User;
use App\Models\UserAward;
use Filament\Actions\AttachAction;
use Filament\Actions\DetachAction;
use Filament\Actions\DetachBulkAction;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/**
 * Attach and detach actions for the user-award pivot (a user's Awards tab and
 * an award's Users tab). The pivot is a plain belongsToMany, so attaching and
 * detaching fire no UserAward model events; these actions fire the app events.
 */
trait DispatchesUserAwardEvents
{
    /** @var list<UserAward> rows a detach is about to delete, announced once it has */
    private array $detachingAwards = [];

    protected function userAwardAttachAction(): AttachAction
    {
        return AttachAction::make()
            ->after(function (array $data): void {
                foreach ($this->userAwardsFor(Arr::wrap($data['recordId'] ?? [])) as $userAward) {
                    AwardAwarded::dispatch($userAward);
                }
            });
    }

    protected function userAwardDetachAction(): DetachAction
    {
        return DetachAction::make()
            ->before(fn (Model $record) => $this->detachingAwards = $this->userAwardsFor([$record])->all())
            ->after(fn () => $this->dispatchAwardsRemoved());
    }

    protected function userAwardDetachBulkAction(): DetachBulkAction
    {
        return DetachBulkAction::make()
            ->before(fn (EloquentCollection $records) => $this->detachingAwards = $this->userAwardsFor($records->all())->all())
            ->after(fn () => $this->dispatchAwardsRemoved());
    }

    /**
     * The pivot rows between the owner record and the given rows (or ids).
     *
     * @param  array<mixed>                       $records
     * @return EloquentCollection<int, UserAward>
     */
    private function userAwardsFor(array $records): EloquentCollection
    {
        $owner = $this->getOwnerRecord();
        [$ownerColumn, $recordColumn] = $owner instanceof User ? ['user_id', 'award_id'] : ['award_id', 'user_id'];

        return UserAward::query()
            ->where($ownerColumn, $owner->getKey())
            ->whereIn($recordColumn, array_map(fn ($r) => $r instanceof Model ? $r->getKey() : $r, $records))
            ->get();
    }

    private function dispatchAwardsRemoved(): void
    {
        foreach ($this->detachingAwards as $userAward) {
            AwardRemoved::dispatch($userAward);
        }

        $this->detachingAwards = [];
    }
}
