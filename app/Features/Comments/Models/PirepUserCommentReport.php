<?php

declare(strict_types=1);

namespace App\Features\Comments\Models;

use App\Contracts\Model;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * One pilot's report of a comment. One per pilot per comment.
 *
 * @property int         $id
 * @property int         $comment_id
 * @property int         $user_id
 * @property string|null $reason
 * @property Carbon|null $resolved_at
 * @property int|null    $resolved_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read PirepUserComment|null $comment
 * @property-read User|null             $user
 *
 * @method static Builder<static>|PirepUserCommentReport query()
 *
 * @mixin \Eloquent
 */
class PirepUserCommentReport extends Model
{
    public $table = 'pirep_user_comment_reports';

    protected $fillable = ['comment_id', 'user_id', 'reason'];

    /** @return BelongsTo<PirepUserComment, $this> */
    public function comment(): BelongsTo
    {
        return $this->belongsTo(PirepUserComment::class, 'comment_id')->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime'];
    }
}
