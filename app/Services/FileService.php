<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Service;
use App\Exceptions\FileTypeNotAllowed;
use App\Models\File;
use Exception;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class FileService extends Service
{
    /**
     * Save a file to disk and return a File asset
     */
    public function saveFile(UploadedFile $file, string $folder, array $attrs): File
    {
        $attrs = array_merge([
            'name'           => '',
            'description'    => '',
            'public'         => false,
            'ref_model_type' => '',
            'ref_model_id'   => '',
            'disk'           => File::uploadDisk(),
        ], $attrs);

        $id = Str::nanoid();
        $path_info = pathinfo($file->getClientOriginalName());

        $extension = strtolower($path_info['extension'] ?? '');
        if (!in_array($extension, config('phpvms.file_upload_extensions', []), true)) {
            throw new FileTypeNotAllowed($extension);
        }

        // Create the file, add the ID to the front of the file to account
        // for any duplicate filenames, but still can be found in an `ls`
        $filename = $id.'_'.Str::slug(trim($path_info['filename'])).'.'.$extension;
        $file_path = $file->storeAs($folder, $filename, $attrs['disk']);

        Log::info('File saved to '.$file_path);

        $asset = new File($attrs);
        $asset->id = $id;
        $asset->path = $file_path;
        $asset->save();

        return $asset;
    }

    /**
     * Change a file in place, so pilots who bought it keep it. A new `path` (with its
     * `disk`) replaces the stored file; a price moves it out of the web folder.
     *
     * @param array{name?: string, description?: string|null, price?: int|null, path?: string, disk?: string|null} $attrs
     *
     * @throws RuntimeException When the file cannot be sold: it is missing or cannot be made private
     */
    public function update(File $file, array $attrs): File
    {
        $oldPath = (string) $file->path;
        $oldDisk = $this->diskOf($file);
        $replaced = isset($attrs['path']) && $attrs['path'] !== $oldPath;

        if (!$replaced && !empty($attrs['price'])) {
            if ($attrs['price'] !== $file->price && !Str::startsWith($oldPath, 'http') && !Storage::disk($oldDisk)->exists($oldPath)) {
                throw new RuntimeException('File '.$file->id.' cannot be sold, it is missing from storage');
            }

            $this->makePrivate($file);
        }

        $file->update($attrs);

        if ($replaced && $oldPath !== '' && !Str::startsWith($oldPath, 'http') && $this->sharing($oldDisk, $oldPath)->doesntExist()) {
            Storage::disk($oldDisk)->delete($oldPath);
        }

        return $file;
    }

    /**
     * Move an upload that the web server can reach to the private disk, for every file
     * that uses it. Links and cloud files stay where they are.
     *
     * @throws RuntimeException When the file cannot be moved; nothing has changed then
     */
    public function makePrivate(File $file): void
    {
        $disk = $this->diskOf($file);
        $path = (string) $file->path;

        if (Str::startsWith($path, 'http') || $disk === 'local' || config('filesystems.disks.'.$disk.'.driver') !== 'local') {
            return;
        }

        $private = Storage::disk('local');
        $newPath = $private->exists($path) ? 'files/'.$file->id.'/'.basename($path) : $path;

        $stream = Storage::disk($disk)->readStream($path);
        $copied = is_resource($stream) && $private->writeStream($newPath, $stream);
        if (is_resource($stream)) {
            fclose($stream);
        }

        $failed = new RuntimeException('Could not move file '.$file->id.' to private storage');

        try {
            throw_unless($copied, $failed);

            // The public copy goes last, so a failed write leaves the old location working.
            // The disks return false instead of throwing, and a copy left in the web folder
            // would still be open to anyone, so that undoes the move too.
            DB::transaction(function () use ($disk, $path, $newPath, $failed): void {
                $this->sharing($disk, $path)->update(['disk' => 'local', 'path' => $newPath]);
                throw_unless(Storage::disk($disk)->delete($path), $failed);
            });
        } catch (Throwable $throwable) {
            $private->delete($newPath);

            throw $throwable;
        }

        $file->refresh();
    }

    /**
     * Send a paid file to a pilot who owns it, without giving away a lasting address
     */
    public function deliver(File $file): RedirectResponse|StreamedResponse
    {
        if (Str::startsWith((string) $file->path, 'http')) {
            return redirect()->away($file->path);
        }

        $disk = $this->diskOf($file);
        $storage = Storage::disk($disk);

        if (config('filesystems.disks.'.$disk.'.driver') !== 'local' && $storage->providesTemporaryUrls()) {
            return redirect()->away($storage->temporaryUrl($file->path, now()->addMinutes(5)));
        }

        return $storage->download($file->path, $file->filename);
    }

    /**
     * Remove a file, and its upload unless another file still uses it
     *
     *
     * @throws Exception
     */
    public function removeFile(File $file): void
    {
        $disk = $this->diskOf($file);
        $path = (string) $file->path;

        $file->delete();

        if ($path !== '' && !Str::startsWith($path, 'http') && $this->sharing($disk, $path)->doesntExist()) {
            Storage::disk($disk)->delete($path);
        }
    }

    /**
     * Every file that uses the same stored upload
     *
     * @return Builder<File>
     */
    private function sharing(string $disk, string $path): Builder
    {
        return File::query()
            ->where('path', $path)
            ->where(fn (Builder $query): Builder => $query
                ->where('disk', $disk)
                ->when($disk === config('filesystems.public_files'), fn (Builder $query): Builder => $query->orWhereNull('disk')));
    }

    /**
     * Older uploads have no disk stored: they are on the public files disk
     */
    private function diskOf(File $file): string
    {
        return $file->disk ?: (string) config('filesystems.public_files');
    }
}
