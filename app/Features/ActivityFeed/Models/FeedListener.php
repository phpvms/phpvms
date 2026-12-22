<?php

declare(strict_types=1);

namespace App\Features\ActivityFeed\Models;

use App\Contracts\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * The on/off switch of one feed key. A key with no row is on. Off stops new
 * entries only; entries already written stay.
 *
 * @property int         $id
 * @property string      $key
 * @property bool        $enabled
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 *
 * @method static Builder<static>|FeedListener query()
 *
 * @mixin \Eloquent
 */
class FeedListener extends Model
{
    public $table = 'activity_feed_listeners';

    protected $fillable = ['key', 'enabled'];

    public static function isOn(string $key): bool
    {
        return !self::query()->where('key', $key)->where('enabled', false)->exists();
    }

    protected function casts(): array
    {
        return ['enabled' => 'boolean'];
    }
}
