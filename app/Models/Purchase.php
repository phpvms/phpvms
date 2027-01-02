<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\Model;
use Database\Factories\PurchaseFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Override;

/**
 * Something a pilot bought from their balance. Having the row is owning the item.
 *
 * @property int         $id
 * @property int         $user_id
 * @property string      $item_type
 * @property string      $item_id
 * @property string      $item_name
 * @property int         $amount
 * @property string      $currency
 * @property int         $journal_id
 * @property int|null    $airline_journal_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read User|null $user
 *
 * @method static PurchaseFactory          factory($count = null, $state = [])
 * @method static Builder<static>|Purchase newModelQuery()
 * @method static Builder<static>|Purchase newQuery()
 * @method static Builder<static>|Purchase query()
 *
 * @mixin \Eloquent
 */
class Purchase extends Model
{
    /** @use HasFactory<PurchaseFactory> */
    use HasFactory;

    protected $table = 'purchases';

    protected $fillable = [
        'user_id',
        'item_type',
        'item_id',
        'item_name',
        'amount',
        'currency',
        'journal_id',
        'airline_journal_id',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function item(): MorphTo
    {
        return $this->morphTo();
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'amount' => 'integer',
        ];
    }
}
