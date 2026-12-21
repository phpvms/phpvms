<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Models;

use App\Contracts\Model;
use App\Features\Tour\Models\UserTour;
use App\Models\Bid;
use App\Models\Pirep;
use App\Models\User;
use App\Models\UserAward;
use Database\Factories\FeedEntryFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model as EloquentModel;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * One entry in the activity feed: something a pilot did, written by a listener.
 *
 * @property int                       $id
 * @property string                    $listener
 * @property int                       $user_id
 * @property string                    $subject_type
 * @property string                    $subject_id
 * @property string                    $occurrence
 * @property array<string, mixed>|null $data
 * @property Carbon|null               $created_at
 * @property Carbon|null               $updated_at
 * @property-read User|null            $user
 * @property-read EloquentModel|null $subject
 *
 * @method static Builder<static>|FeedEntry query()
 *
 * @mixin \Eloquent
 */
class FeedEntry extends Model
{
    /** @use HasFactory<FeedEntryFactory> */
    use HasFactory;

    /**
     * Short names stored in `subject_type`, kept here rather than in a global
     * morph map so moving a class never breaks a stored row and other
     * polymorphic tables keep their class names.
     */
    public const array TYPES = [
        'pirep'      => Pirep::class,
        'user'       => User::class,
        'user_award' => UserAward::class,
        'user_tour'  => UserTour::class,
        'bid'        => Bid::class,
    ];

    public $table = 'activity_feed';

    protected $fillable = [
        'listener',
        'user_id',
        'subject_type',
        'subject_id',
        'occurrence',
        'data',
        'created_at',
    ];

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return MorphTo<EloquentModel, $this> */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }

    /**
     * The `subject_type` stored for a model: its short name, or the class name
     * for a model the feed has no name for.
     */
    public static function typeFor(EloquentModel $subject): string
    {
        return array_search($subject::class, self::TYPES, true) ?: $subject->getMorphClass();
    }

    /**
     * Every entry about one subject. The id is bound as a string, the column
     * type, which Postgres requires.
     *
     * @return Builder<static>
     */
    public static function forSubject(EloquentModel $subject): Builder
    {
        return static::query()
            ->where('subject_type', self::typeFor($subject))
            ->where('subject_id', (string) $subject->getKey());
    }

    /**
     * Lets `subject()` load a row stored with a short name (lazy loading).
     */
    #[Override]
    public static function getActualClassNameForMorph($class): string
    {
        return self::TYPES[$class] ?? parent::getActualClassNameForMorph($class);
    }

    /**
     * Eager loading resolves the type on the base Model, not here, so the
     * relation maps the short name itself (SubjectMorphTo).
     *
     * @template TRelatedModel of EloquentModel
     * @template TDeclaringModel of EloquentModel
     *
     * @param  Builder<TRelatedModel>                  $query
     * @param  TDeclaringModel                         $parent
     * @return MorphTo<TRelatedModel, TDeclaringModel>
     */
    #[Override]
    protected function newMorphTo(Builder $query, EloquentModel $parent, $foreignKey, $ownerKey, $type, $relation): MorphTo
    {
        return new SubjectMorphTo($query, $parent, $foreignKey, $ownerKey, $type, $relation);
    }

    /**
     * The factory lives in Database\Factories with every other one.
     */
    protected static function newFactory(): FeedEntryFactory
    {
        return FeedEntryFactory::new();
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'user_id' => 'integer',
            'data'    => 'array',
        ];
    }
}
