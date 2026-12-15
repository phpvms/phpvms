<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\Model;
use Database\Factories\PageRevisionFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Override;

/**
 * A snapshot of what a page looked like at one publish.
 *
 * Written by publishing, never by editing: the draft is already a safe place to
 * work, so versioning keystrokes would only add noise to the list an author has
 * to read when recovering.
 *
 * @property int         $id
 * @property int         $page_id
 * @property string|null $body
 * @property Carbon|null $published_at
 * @property int|null    $published_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Page   $page
 * @property-read ?User  $author
 * @property-read Collection<int, PageSection> $sections
 *
 * @method static Builder<static>|PageRevision newModelQuery()
 * @method static Builder<static>|PageRevision newQuery()
 * @method static Builder<static>|PageRevision query()
 *
 * @mixin \Eloquent
 */
class PageRevision extends Model
{
    /** @use HasFactory<PageRevisionFactory> */
    use HasFactory;

    public $table = 'page_revisions';

    protected $fillable = [
        'page_id',
        'body',
        'published_at',
        'published_by',
    ];

    #[Override]
    protected function casts(): array
    {
        return [
            'published_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Page, $this>
     */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class, 'page_id');
    }

    /**
     * The section snapshot of this publish, in display order.
     *
     * @return HasMany<PageSection, $this>
     */
    public function sections(): HasMany
    {
        return $this->hasMany(PageSection::class, 'page_revision_id')
            ->where('stage', PageSection::STAGE_REVISION)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }
}
