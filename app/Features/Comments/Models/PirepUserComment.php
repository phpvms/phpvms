<?php

declare(strict_types=1);

namespace App\Features\Comments\Models;

use App\Contracts\Model;
use App\Models\Pirep;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * A pilot's comment on a PIREP. Replies are one level deep, GitHub style:
 * `parent_id` always points at a top-level comment.
 *
 * @property int         $id
 * @property string      $pirep_id
 * @property int         $user_id
 * @property int|null    $parent_id
 * @property string      $body
 * @property Carbon|null $edited_at
 * @property Carbon|null $hidden_at
 * @property int|null    $hidden_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Pirep|null $pirep
 * @property-read User|null  $user
 *
 * @method static Builder<static>|PirepUserComment query()
 *
 * @mixin \Eloquent
 */
class PirepUserComment extends Model
{
    use SoftDeletes;

    public const int MAX_LENGTH = 5000;

    /** Permission subject: `view|edit|delete:pirep-user-comment`, as the resource derives it. */
    public const string SUBJECT = 'pirep-user-comment';

    public $table = 'pirep_user_comments';

    protected $fillable = ['pirep_id', 'user_id', 'parent_id', 'body'];

    /** @return BelongsTo<Pirep, $this> */
    public function pirep(): BelongsTo
    {
        return $this->belongsTo(Pirep::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<self, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id')->withTrashed();
    }

    /** @return HasMany<self, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id');
    }

    /** @return HasMany<PirepUserCommentReport, $this> */
    public function reports(): HasMany
    {
        return $this->hasMany(PirepUserCommentReport::class, 'comment_id');
    }

    protected function casts(): array
    {
        return ['edited_at' => 'datetime', 'hidden_at' => 'datetime'];
    }
}
