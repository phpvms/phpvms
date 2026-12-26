<?php

declare(strict_types=1);

namespace App\Features\Assets;

use App\Models\Asset;
use App\Models\FlightBundle;
use finfo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

/**
 * Stores and lists assets. The single place that decides an asset's content
 * type, its stored path and its change stamp — none of which a caller supplies,
 * because all three are load-bearing downstream and a module getting any of
 * them wrong fails silently at the consumer.
 */
class AssetService
{
    /**
     * {@see find()} results for the life of this instance, keyed by slot then
     * key. A miss is stored too — `array_key_exists()` on the inner array is
     * what tells "queried, found nothing" apart from "never queried", since a
     * bare `null` value cannot.
     *
     * Bound {@see scoped()} in AppServiceProvider rather than singleton, so
     * Octane resets this between requests instead of leaking one request's
     * assets into the next. Invalidated by {@see Asset::booted()}'s `saved`
     * and `deleted` hooks, which cover every write path — the ones on this
     * class and a write made directly through the model — because they all
     * persist through Eloquent, which is what fires those events.
     *
     * @var array<string, array<string, ?Asset>>
     */
    private array $findMemo = [];

    /**
     * Store an uploaded file as an asset, replacing any existing asset with the
     * same (slot, key).
     *
     * `$storage` names the disk the bytes land on, and defaults to the local
     * disk, which has no URL of its own. A caller that wants its asset linkable
     * passes a disk that declares one — `config('filesystems.public_files')`
     * for site branding, which renders on the login screen. That decision is
     * the caller's: this service does not read config to guess it.
     *
     * The uploader chooses slot, key and the bytes. The content type is NOT
     * taken from the request: UploadedFile::getClientMimeType() is
     * attacker-supplied, so trusting it would let a caller register a script as
     * an image and have it replayed with a Content-Type a browser executes.
     *
     * By default the type is sniffed from the bytes. `$type` lets a caller name
     * the kind instead, for the text formats sniffing cannot see; sniffing then
     * acts as a veto rather than the source of truth. Either way the stored
     * content type comes from the AssetTypes registry. See resolveKind().
     *
     * @throws InvalidArgumentException when nothing accepts the bytes, or they
     *                                  contradict a declared `$type`
     */
    public function store(
        UploadedFile $file,
        string $slot,
        string $key,
        string $source = Asset::SOURCE_CORE,
        ?string $name = null,
        ?int $userId = null,
        string $storage = Asset::STORAGE_LOCAL,
        ?string $type = null,
    ): Asset {
        return $this->storeContents($file->get(), $slot, $key, $source, $name, $userId, $storage, $type);
    }

    /**
     * Same rules as {@see store()}, for callers that already hold the bytes —
     * a generated derivative, or a file being moved in from somewhere else.
     *
     * @throws InvalidArgumentException when the bytes' content type is not one
     *                                  this slot's kind accepts
     */
    public function storeContents(
        string $contents,
        string $slot,
        string $key,
        string $source = Asset::SOURCE_CORE,
        ?string $name = null,
        ?int $userId = null,
        string $storage = Asset::STORAGE_LOCAL,
        ?string $type = null,
    ): Asset {
        $slot = $this->validSlot($slot);
        $storage = $this->validStorage($storage);
        [$type, $extension, $contentType] = $this->resolveKind($contents, $type);

        $existing = Asset::query()->slot($slot)->where('key', $key)->first();

        // Path is keyed on a fresh unique id rather than on {slot}/{key}, so a
        // replacement never overwrites the bytes a consumer may still be
        // fetching, and two assets can never contend for one path.
        $path = Asset::PATH_PREFIX.'/'.$slot.'/'.uniqid('', true).'.'.$extension;
        $disk = Storage::disk($storage);

        // Checked, not assumed. Both `local` and `public` are configured
        // `'throw' => false` (config/filesystems.php:58,67), so a failed write —
        // a full disk, bad permissions, an S3 refusal — returns false instead of
        // raising, and persisting the row anyway leaves an asset pointing at a
        // file that does not exist.
        if ($disk->put($path, $contents) === false) {
            throw new RuntimeException("Could not write asset bytes to [{$path}] on disk [{$storage}].");
        }

        // Explicit, matching ImageUploadService::store(). A disk that declares a
        // URL can point at S3/R2, where a bare put() takes the bucket default
        // and the URL would 403. rescue() because a local disk has no
        // per-object visibility to set.
        if (Asset::diskDeclaresUrl($storage)) {
            rescue(fn () => $disk->setVisibility($path, 'public'), report: false);
        }

        return $this->write($existing, [
            'key'          => $key,
            'slot'         => $slot,
            'type'         => $type,
            'source'       => $source,
            'name'         => $name,
            'content_type' => $contentType,
            'path'         => $path,
            'storage'      => $storage,
            'last_update'  => $this->stamp($contents),
            'size'         => strlen($contents),
            'updated_by'   => $userId,
        ]);
    }

    /**
     * Record a file that is ALREADY on the right disk as an asset, in place —
     * no copy, no new path.
     *
     * For migrating something into assets without breaking the URL it is
     * already served under: a public asset's URL is derived from its path, so
     * copying the bytes to a fresh path would silently change every URL an
     * install has already published. The file keeps its own layout; only the
     * row is new.
     *
     * @param string $path location on `$storage`
     *
     * @throws InvalidArgumentException when the file is missing, or its content
     *                                  type is not one we accept
     */
    public function adopt(
        string $path,
        string $slot,
        string $key,
        string $source = Asset::SOURCE_CORE,
        ?string $name = null,
        string $storage = Asset::STORAGE_LOCAL,
    ): Asset {
        $storage = $this->validStorage($storage);
        $disk = Storage::disk($storage);

        if (!$disk->exists($path)) {
            throw new InvalidArgumentException("No file to adopt at [{$path}].");
        }

        $slot = $this->validSlot($slot);
        $contents = (string) $disk->get($path);
        $contentType = (string) new finfo(FILEINFO_MIME_TYPE)->buffer($contents);
        [$type] = $this->kindFor($contentType);

        return $this->write(Asset::query()->slot($slot)->where('key', $key)->first(), [
            'key'          => $key,
            'slot'         => $slot,
            'type'         => $type,
            'source'       => $source,
            'name'         => $name,
            'content_type' => $contentType,
            'path'         => $path,
            'storage'      => $storage,
            'last_update'  => $this->stamp($contents),
            'size'         => strlen($contents),
        ]);
    }

    /**
     * Record an EXTERNAL URL as an asset: no bytes, no disk, `path` holds the
     * link and `storage` holds {@see Asset::STORAGE_URL}.
     *
     * Lives here rather than in the admin form that collects the URL because it
     * is the same write as {@see store()} minus the bytes — it replaces the row
     * for a (slot, key) and, through {@see write()}, deletes the file the
     * previous row pointed at. Doing that from the UI layer would mean a raw
     * model write plus a hand-rolled copy of that cleanup at every call site.
     *
     * `$type` is declared, not sniffed: there are no bytes to read. It is only
     * checked against the registry so a link cannot claim a kind nothing serves.
     * `content_type` stays null — we never saw the file, and guessing from the
     * URL's extension would be a lie the delivery layer replays as a header.
     *
     * @throws InvalidArgumentException on a bad slot, an unregistered type, or a
     *                                  URL that is not http(s)
     */
    public function storeLink(
        string $url,
        string $slot,
        string $key,
        string $source = Asset::SOURCE_CORE,
        ?string $name = null,
        ?int $userId = null,
        string $type = AssetTypes::IMAGE,
    ): Asset {
        $slot = $this->validSlot($slot);
        $url = $this->validUrl($url);

        if (app(AssetTypes::class)->canonicalFor($type) === null) {
            throw new InvalidArgumentException("No asset type [{$type}] is registered.");
        }

        return $this->write(Asset::query()->slot($slot)->where('key', $key)->first(), [
            'key'          => $key,
            'slot'         => $slot,
            'type'         => $type,
            'source'       => $source,
            'name'         => $name,
            'content_type' => null,
            'path'         => $url,
            'storage'      => Asset::STORAGE_URL,
            'last_update'  => $this->stamp($url),
            'size'         => 0,
            'updated_by'   => $userId,
        ]);
    }

    /**
     * A link is put straight into an `<img src>` by every consumer, so the
     * scheme is checked here rather than trusted: `javascript:` and `data:` are
     * script in a string, and this value arrives from an admin form.
     *
     * @throws InvalidArgumentException on anything but an absolute http(s) URL
     */
    private function validUrl(string $url): string
    {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));

        if (!in_array($scheme, ['http', 'https'], true) || blank(parse_url($url, PHP_URL_HOST))) {
            throw new InvalidArgumentException("Invalid asset URL [{$url}]: expected an absolute http or https address.");
        }

        return $url;
    }

    /**
     * A slot is a free vocabulary — modules declare their own — but not a free
     * string. It becomes a directory name and a URL segment downstream, so the
     * format is what stands in for the closed list that used to guard this: no
     * separators, no traversal, no surprises in a path.
     *
     * @throws InvalidArgumentException on anything outside [a-z0-9-]
     */
    private function validSlot(string $slot): string
    {
        if (preg_match('/^[a-z][a-z0-9-]*$/', $slot) !== 1) {
            throw new InvalidArgumentException(
                "Invalid asset slot [{$slot}]: expected lowercase letters, digits and hyphens."
            );
        }

        return $slot;
    }

    /**
     * The disk bytes may be written to.
     *
     * `url` is the sentinel meaning "this asset is a link" (Asset::STORAGE_URL),
     * so it can never name a disk here: a row written with it would claim its
     * `path` is a URL when it is a path. That is also the guard against an
     * install configuring a disk under that literal name — there would be no
     * way to tell the two apart afterwards, so the write is refused rather than
     * silently reinterpreted.
     *
     * @throws InvalidArgumentException on the sentinel or an unconfigured disk
     */
    private function validStorage(string $storage): string
    {
        if ($storage === Asset::STORAGE_URL) {
            throw new InvalidArgumentException(
                'Asset storage ['.Asset::STORAGE_URL.'] is reserved for external links and cannot name a disk.'
            );
        }

        if (!is_array(config("filesystems.disks.{$storage}"))) {
            throw new InvalidArgumentException("No filesystem disk [{$storage}] is configured.");
        }

        return $storage;
    }

    /**
     * Decide the kind, extension and stored content type for some bytes.
     *
     * Two routes, because sniffing cannot see every format:
     *
     * - **Nothing declared** — sniff and let the bytes name themselves. Right
     *   for images and audio, where the magic bytes are unambiguous, and it
     *   stays the default so the common path cannot be talked into anything.
     * - **A kind declared** — the caller says what it is storing, for the text
     *   formats sniffing reads as `text/plain` (a stylesheet always, a script
     *   often). Sniffing is not skipped: it is demoted to a veto. If the bytes
     *   sniff to a kind we recognise and it is not the declared one, the store
     *   is refused, so a PNG cannot be filed as a stylesheet. A sniff that
     *   AGREES is still the better answer than the kind's canonical type, so it
     *   wins — declaring `image` for SVG bytes must not file them as PNG. Only
     *   when the sniff says nothing does the kind's canonical entry stand in.
     *   Either way the content type comes from the registry, never the caller.
     *
     * @return array{0: string, 1: string, 2: string} [type, extension, content type]
     *
     * @throws InvalidArgumentException when nothing accepts the bytes, the
     *                                  declared kind is unknown, or the bytes
     *                                  contradict the declared kind
     */
    private function resolveKind(string $contents, ?string $declaredType): array
    {
        $sniffed = (string) new finfo(FILEINFO_MIME_TYPE)->buffer($contents);

        if ($declaredType === null) {
            [$type, $extension] = $this->kindFor($sniffed);

            return [$type, $extension, $sniffed];
        }

        $types = app(AssetTypes::class);
        $canonical = $types->canonicalFor($declaredType);

        if ($canonical === null) {
            throw new InvalidArgumentException(
                "No asset type [{$declaredType}] is registered."
            );
        }

        // The veto. An unrecognised sniff (text/plain, and everything else we
        // do not register) says nothing either way and is allowed through —
        // that is the whole reason this route exists. A sniff we DO recognise
        // is authoritative, and disagreeing with the declaration means the
        // caller is wrong about its own bytes.
        $sniffedType = $types->typeFor($sniffed);

        if ($sniffedType !== null && $sniffedType !== $declaredType) {
            throw new InvalidArgumentException(
                "Asset declared as [{$declaredType}] but its bytes are [{$sniffed}]."
            );
        }

        // The sniff recognised the bytes AND agrees with the declaration, so it
        // is more specific than the kind's canonical entry and is what gets
        // stored. Falling back to the canonical one here is what filed SVG bytes
        // declared `image` as image/png with a .png extension — replayed as the
        // wrong Content-Type on delivery, and invisible to anything keyed on the
        // extension (GenerateBrandingSizes' SVG branch).
        if ($sniffedType !== null) {
            return [$declaredType, (string) $types->extensionFor($sniffed), $sniffed];
        }

        return [$declaredType, $canonical[1], $canonical[0]];
    }

    private function kindFor(string $contentType): array
    {
        $types = app(AssetTypes::class);
        $type = $types->typeFor($contentType);
        $extension = $types->extensionFor($contentType);

        if ($type === null || $extension === null) {
            throw new InvalidArgumentException(
                "Unsupported asset content type [{$contentType}]."
            );
        }

        return [$type, $extension];
    }

    /**
     * Create or replace the row for a (slot, key), cleaning up the file the old
     * row pointed at.
     *
     * @param array<string, mixed> $attributes
     */
    private function write(?Asset $existing, array $attributes): Asset
    {
        if (!$existing instanceof Asset) {
            return Asset::create($attributes);
        }

        // Captured before the update, because a replacement may move the asset
        // to another disk, or turn it into a link — deleting from the NEW
        // storage would leave the old file behind, and on a disk with a URL
        // that means bytes still reachable.
        $previousDisk = $existing->diskName();
        $previousPath = $existing->path;
        $wasLink = $existing->isLink();

        $existing->update($attributes);

        // Done after the row points at the new file, so a failure above leaves
        // the old bytes reachable rather than the row dangling. Skipped when
        // the row still points at the same file on the same disk, which is what
        // an adopt() of an already-adopted path does — deleting there would
        // destroy the asset. A link had no file to begin with.
        $moved = $previousPath !== $existing->path || $previousDisk !== $existing->diskName();

        if (!$wasLink && $moved) {
            Storage::disk($previousDisk)->delete($previousPath);
        }

        return $existing->refresh();
    }

    /**
     * The change stamp consumers compare. A content hash rather than a
     * timestamp, so re-uploading identical bytes does not force every client to
     * re-download; consumers compare it for equality only and never order it,
     * which is what lets this be a hash at all.
     *
     * crc32b, the same algorithm the retired `airlines.logo_hash` column used,
     * so an airline mark reads the same shape of stamp after moving here.
     */
    public function stamp(string $contents): string
    {
        return hash('crc32b', $contents);
    }

    /**
     * @return Collection<int, Asset>
     */
    public function list(?string $slot = null, ?string $type = null, ?string $source = null): Collection
    {
        return Asset::query()
            ->when($slot !== null, fn (Builder $q) => $q->slot($slot))
            ->when($type !== null, fn (Builder $q) => $q->type($type))
            ->when($source !== null, fn (Builder $q) => $q->source($source))
            ->orderBy('slot')
            ->orderBy('key')
            ->get();
    }

    public function find(string $slot, string $key): ?Asset
    {
        if (array_key_exists($slot, $this->findMemo) && array_key_exists($key, $this->findMemo[$slot])) {
            return $this->findMemo[$slot][$key];
        }

        return $this->findMemo[$slot][$key] = Asset::query()->slot($slot)->where('key', $key)->first();
    }

    /**
     * Drop a memoised {@see find()} result so the next call re-queries.
     * Called from {@see Asset::booted()}'s `saved`/`deleted` hooks — never by
     * a caller directly, since every write already fires one of those.
     */
    public function forgetMemo(string $slot, string $key): void
    {
        unset($this->findMemo[$slot][$key]);
    }

    /**
     * URLs for every asset at `$slot` whose key is in `$keys`, keyed by that
     * key — one `whereIn` query instead of one {@see find()} per key.
     *
     * Keys are cast to strings before the query and before indexing the
     * result, so the comparison stays varchar-to-varchar on every driver
     * regardless of what a caller passes in: `assets.key` is a varchar, and
     * an int compared bare is what let this app's Postgres/MySQL divergence
     * bite before (see {@see FlightBundle::imageUrl()}).
     *
     * A key with no asset, or whose asset has no reachable {@see Asset::url()}
     * (an unreachable disk), is simply absent from the map — the same "not
     * found" a caller already gets from {@see find()}.
     *
     * @param  array<int, string|int> $keys
     * @return array<string, string>  url by key
     */
    public function urlsFor(string $slot, array $keys): array
    {
        if ($keys === []) {
            return [];
        }

        $keys = array_map(strval(...), $keys);

        return Asset::query()
            ->slot($slot)
            ->whereIn('key', $keys)
            ->get()
            ->mapWithKeys(fn (Asset $asset): array => [$asset->key => $asset->url()])
            ->filter(fn (?string $url): bool => $url !== null)
            ->all();
    }
}
