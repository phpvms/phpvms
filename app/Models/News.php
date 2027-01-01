<?php

namespace App\Models;

use App\Contracts\Model;
use App\Enums\NewsStatus;
use Database\Factories\NewsFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Notifications\DatabaseNotificationCollection;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Kyslik\ColumnSortable\Sortable;
use Override;

/**
 * @property int         $id
 * @property int         $user_id
 * @property string      $subject
 * @property string      $slug
 * @property string      $body
 * @property bool        $public
 * @property Carbon|null $published_at
 * @property bool        $notify_on_publish
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read DatabaseNotificationCollection<int, DatabaseNotification> $notifications
 * @property-read int|null $notifications_count
 * @property-read User|null $user
 *
 * @method static NewsFactory          factory($count = null, $state = [])
 * @method static Builder<static>|News newModelQuery()
 * @method static Builder<static>|News newQuery()
 * @method static Builder<static>|News query()
 * @method static Builder<static>|News sortable($defaultParameters = null)
 * @method static Builder<static>|News whereBody($value)
 * @method static Builder<static>|News whereCreatedAt($value)
 * @method static Builder<static>|News whereId($value)
 * @method static Builder<static>|News whereSubject($value)
 * @method static Builder<static>|News whereUpdatedAt($value)
 * @method static Builder<static>|News whereUserId($value)
 *
 * @mixin \Eloquent
 */
class News extends Model
{
    /** @use HasFactory<NewsFactory> */
    use HasFactory;

    use Notifiable;
    use Sortable;

    public $table = 'news';

    protected $fillable = [
        'user_id',
        'subject',
        'slug',
        'body',
        'public',
        'published_at',
    ];

    protected $attributes = [
        'public'            => false,
        'notify_on_publish' => false,
    ];

    /** Internal bookkeeping of NewsService, not part of the API. */
    protected $hidden = [
        'notify_on_publish',
    ];

    /**
     * An empty slug is filled from the subject on save, and a slug that is
     * already taken gets a -2, -3 suffix so the column stays unique.
     */
    #[Override]
    protected static function booted(): void
    {
        static::saving(function (News $news): void {
            $news->slug = $news->uniqueSlug();
        });
    }

    private function uniqueSlug(): string
    {
        $base = filled($this->slug) ? Str::slug((string) $this->slug) : '';

        if ($base === '') {
            $base = (string) Str::slug((string) $this->subject);
        }

        if ($base === '') {
            $base = 'news';
        }

        $slug = $base;
        $suffix = 2;

        while (static::query()
            ->where('slug', $slug)
            ->when($this->exists, fn (Builder $query) => $query->whereKeyNot($this->getKey()))
            ->exists()) {
            $slug = $base.'-'.$suffix;
            $suffix++;
        }

        return $slug;
    }

    /**
     * News a viewer may see: published (not a draft, not scheduled) and, for a
     * guest, public. Signed-in viewers also see published private items.
     */
    #[Scope]
    protected function visible(Builder $query, ?User $viewer = null): Builder
    {
        $viewer ??= Auth::user();

        return $query
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now())
            ->unless($viewer instanceof User, fn (Builder $query) => $query->where('public', true));
    }

    /**
     * Newest first by publish date, so scheduled news appears on top when it
     * goes live rather than where it was written.
     */
    #[Scope]
    protected function latestPublished(Builder $query): Builder
    {
        return $query->orderByDesc('published_at')->orderByDesc('id');
    }

    /**
     * The query counterpart of `status()`.
     */
    #[Scope]
    protected function withStatus(Builder $query, NewsStatus $status): Builder
    {
        return match ($status) {
            NewsStatus::Draft     => $query->whereNull('published_at'),
            NewsStatus::Scheduled => $query->where('published_at', '>', now()),
            NewsStatus::Published => $query->where('published_at', '<=', now()),
        };
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'public'            => 'boolean',
            'published_at'      => 'datetime',
            'notify_on_publish' => 'boolean',
        ];
    }

    public function status(): NewsStatus
    {
        return match (true) {
            $this->published_at === null    => NewsStatus::Draft,
            $this->published_at->isFuture() => NewsStatus::Scheduled,
            default                         => NewsStatus::Published,
        };
    }

    public function isLive(): bool
    {
        return $this->status() === NewsStatus::Published;
    }

    public array $sortable = [
        'id',
        'subject',
        'user_id',
        'created_at',
    ];

    /**
     * Relationships
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
