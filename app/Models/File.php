<?php

namespace App\Models;

use App\Contracts\Model;
use App\Contracts\Purchasable;
use App\Traits\HasNanoIds;
use Database\Factories\FileFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Override;

/**
 * @property string      $id
 * @property string      $name
 * @property string|null $description
 * @property string|null $disk
 * @property string|null $path
 * @property bool        $public
 * @property int         $download_count
 * @property int|null    $price
 * @property string|null $ref_model_type
 * @property string|null $ref_model_id
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read mixed $extension
 * @property-read string $filename
 * @property-read bool $is_external_file
 * @property-read mixed $url
 * @property-read \Illuminate\Database\Eloquent\Model|null $owner
 *
 * @method static FileFactory          factory($count = null, $state = [])
 * @method static Builder<static>|File newModelQuery()
 * @method static Builder<static>|File newQuery()
 * @method static Builder<static>|File query()
 * @method static Builder<static>|File whereCreatedAt($value)
 * @method static Builder<static>|File whereDescription($value)
 * @method static Builder<static>|File whereDisk($value)
 * @method static Builder<static>|File whereDownloadCount($value)
 * @method static Builder<static>|File whereId($value)
 * @method static Builder<static>|File whereName($value)
 * @method static Builder<static>|File wherePath($value)
 * @method static Builder<static>|File wherePublic($value)
 * @method static Builder<static>|File whereRefModelId($value)
 * @method static Builder<static>|File whereRefModelType($value)
 * @method static Builder<static>|File whereUpdatedAt($value)
 *
 * @mixin \Eloquent
 */
class File extends Model implements Purchasable
{
    /** @use HasFactory<FileFactory> */
    use HasFactory;

    use HasNanoIds;

    public $table = 'files';

    protected $fillable = [
        'id',
        'name',
        'description',
        'disk',
        'path',
        'public',
        'price',
        'ref_model_type',
        'ref_model_id',
    ];

    public static array $rules = [
        'name' => 'required',
    ];

    private ?array $pathinfo = null;

    /**
     * Where a new upload goes. With a local public disk, uploads go to the private
     * disk and leave through the download route.
     */
    public static function uploadDisk(): string
    {
        $disk = (string) config('filesystems.public_files');

        return config('filesystems.disks.'.$disk.'.driver') === 'local' ? 'local' : $disk;
    }

    /**
     * Return the file extension
     */
    public function extension(): Attribute
    {
        return Attribute::make(
            get: function (mixed $_, array $attrs) {
                if (!$this->pathinfo) {
                    $this->pathinfo = pathinfo((string) $this->path);
                }

                return $this->pathinfo['extension'];
            }
        );
    }

    /**
     * Get just the filename
     */
    public function filename(): Attribute
    {
        return Attribute::make(
            get: function (mixed $_, array $attrs): string {
                if (!$this->pathinfo) {
                    $this->pathinfo = pathinfo((string) $this->path);
                }

                return $this->pathinfo['filename'].'.'.$this->pathinfo['extension'];
            }
        );
    }

    /**
     * Get the full URL to this attribute
     */
    public function url(): Attribute
    {
        return Attribute::make(
            get: function (mixed $_, array $attrs) {
                // Never the real address: only the download route checks who bought it
                if ($this->isPriced()) {
                    return route('frontend.downloads.download', [$this->id]);
                }

                if (Str::startsWith($this->path, 'http')) {
                    return $this->path;
                }

                if ($this->disk === 'local') {
                    return route('frontend.downloads.download', [$this->id]);
                }

                $disk = $this->disk ?? config('filesystems.public_files');

                // If the disk isn't stored in public (S3 or something),
                // just pass through the URL call
                if ($disk !== 'public') {
                    return Storage::disk(config('filesystems.public_files'))
                        ->url($this->path);
                }

                // Otherwise, figure out the public URL and save there
                return asset(Storage::disk('public')->url($this->path));
            }
        );
    }

    public function isExternalFile(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value, array $attrs): bool => !$this->isPriced() && is_null($attrs['disk']) && !str_contains((string) $this->url, (string) config('app.url')),
        );
    }

    /**
     * The airline, airport, subfleet or aircraft the file belongs to
     */
    public function owner(): MorphTo
    {
        return $this->morphTo('owner', 'ref_model_type', 'ref_model_id');
    }

    public function purchases(): MorphMany
    {
        return $this->morphMany(Purchase::class, 'item');
    }

    public function isPriced(): bool
    {
        return $this->price !== null;
    }

    public function purchasePrice(): ?int
    {
        return $this->price;
    }

    public function purchaseName(): string
    {
        return $this->name;
    }

    /**
     * A file whose owner is deleted is off the downloads page, so it is not for sale
     */
    public function isPurchasable(): bool
    {
        return $this->isPriced() && $this->owner !== null;
    }

    /**
     * Free is always stored as null
     */
    protected function price(): Attribute
    {
        return Attribute::make(
            set: fn (int|string|null $value): ?int => (int) $value ?: null,
        );
    }

    #[Override]
    protected function casts(): array
    {
        return [
            'public' => 'boolean',
            'price'  => 'integer',
        ];
    }
}
