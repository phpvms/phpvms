<?php

declare(strict_types=1);

namespace App\Models;

use App\Contracts\Model;
use Database\Factories\PageSectionFactory;
use Illuminate\Database\Eloquent\Attributes\WithoutIncrementing;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Override;

/**
 * One section instance of a page, at one stage (draft, published or revision).
 *
 * The row id is the section's stable id while it lives in that stage; copies
 * made by publishing or restoring get a fresh UUID so ids stay unique per row.
 * `options` is long text holding one section's JSON-encoded option values, so
 * the encoded key order survives on every database (MySQL's JSON type sorts
 * object keys).
 *
 * @property string               $id
 * @property int                  $page_id
 * @property int|null             $page_revision_id
 * @property string               $stage
 * @property string               $type
 * @property bool                 $enabled
 * @property int                  $sort_order
 * @property array<string, mixed> $options
 * @property Carbon|null          $created_at
 * @property Carbon|null          $updated_at
 * @property-read Page|null                      $page
 * @property-read PageRevision|null              $revision
 */
#[WithoutIncrementing]
class PageSection extends Model
{
    /** @use HasFactory<PageSectionFactory> */
    use HasFactory;

    public const string STAGE_DRAFT = 'draft';

    public const string STAGE_PUBLISHED = 'published';

    public const string STAGE_REVISION = 'revision';

    public $table = 'page_sections';

    protected $keyType = 'string';

    protected $fillable = [
        'id',
        'page_id',
        'page_revision_id',
        'stage',
        'type',
        'enabled',
        'sort_order',
        'options',
    ];

    protected $attributes = [
        'enabled'    => true,
        'sort_order' => 0,
        'options'    => '[]',
    ];

    #[Override]
    protected static function booted(): void
    {
        static::creating(function (PageSection $section): void {
            if (blank($section->id)) {
                $section->id = (string) Str::uuid();
            }
        });
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'enabled'    => 'boolean',
            'sort_order' => 'integer',
            'options'    => 'array',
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
     * @return BelongsTo<PageRevision, $this>
     */
    public function revision(): BelongsTo
    {
        return $this->belongsTo(PageRevision::class, 'page_revision_id');
    }

    /**
     * The canonical document instance shape this row represents.
     *
     * @return array{id: string, type: string, enabled: bool, options: array<string, mixed>}
     */
    public function toInstance(): array
    {
        return [
            'id'      => (string) $this->id,
            'type'    => (string) $this->type,
            'enabled' => (bool) $this->enabled,
            'options' => $this->options,
        ];
    }

    /**
     * An ordered set of rows as the canonical document list.
     *
     * @param  iterable<PageSection>                                                                     $rows
     * @return array<int, array{id: string, type: string, enabled: bool, options: array<string, mixed>}>
     */
    public static function documentFromRows(iterable $rows): array
    {
        $document = [];

        foreach ($rows as $row) {
            $document[] = $row->toInstance();
        }

        return $document;
    }

    /**
     * Copy rows into a stage, giving every copy a fresh id and sequential order.
     *
     * @param iterable<PageSection>                                          $rows
     * @param array{page_id: int, stage: string, page_revision_id: int|null} $attributes
     */
    public static function copyRows(iterable $rows, array $attributes): void
    {
        $order = 0;

        foreach ($rows as $row) {
            static::create([
                'id'               => (string) Str::uuid(),
                'page_id'          => $attributes['page_id'],
                'page_revision_id' => $attributes['page_revision_id'],
                'stage'            => $attributes['stage'],
                'type'             => $row->type,
                'enabled'          => (bool) $row->enabled,
                'sort_order'       => $order++,
                'options'          => $row->options,
            ]);
        }
    }

    /**
     * Whether two ordered sets of rows hold the same section content, ignoring
     * their row ids (copies get new ids) and object key order inside options.
     *
     * @param iterable<PageSection> $left
     * @param iterable<PageSection> $right
     */
    public static function sameContent(iterable $left, iterable $right): bool
    {
        return self::contentKey($left) === self::contentKey($right);
    }

    /**
     * @param  iterable<PageSection>                     $rows
     * @return list<array{0: string, 1: bool, 2: mixed}>
     */
    private static function contentKey(iterable $rows): array
    {
        $key = [];

        foreach ($rows as $row) {
            $key[] = [
                (string) $row->type,
                (bool) $row->enabled,
                self::canonicalize($row->options),
            ];
        }

        return $key;
    }

    /**
     * Sort object keys recursively so option key order never makes equal values
     * compare differently; lists keep their order.
     */
    private static function canonicalize(mixed $value): mixed
    {
        if (!is_array($value)) {
            return $value;
        }

        if (array_is_list($value)) {
            return array_map(self::canonicalize(...), $value);
        }

        ksort($value);

        return array_map(self::canonicalize(...), $value);
    }
}
