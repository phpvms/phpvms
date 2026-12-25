<?php

declare(strict_types=1);

namespace App\Features\Reactions\Models;

use App\Contracts\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * One pilot's one reaction on one thing (the `reactions` table).
 *
 * @property int         $id
 * @property int         $user_id
 * @property string      $reactable_type
 * @property string      $reactable_id
 * @property string      $reaction
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static>|UserReaction query()
 *
 * @mixin \Eloquent
 */
class UserReaction extends Model
{
    public $table = 'reactions';

    protected $fillable = ['user_id', 'reactable_type', 'reactable_id', 'reaction'];

    protected function casts(): array
    {
        return ['user_id' => 'integer'];
    }
}
