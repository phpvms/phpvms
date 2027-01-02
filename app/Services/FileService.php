<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Service;
use App\Exceptions\FileTypeNotAllowed;
use App\Models\File;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
     * Send a paid file to a pilot who owns it, without giving away a lasting address
     */
    public function deliver(File $file): RedirectResponse|StreamedResponse
    {
        if (Str::startsWith((string) $file->path, 'http')) {
            return redirect()->away($file->path);
        }

        $disk = $file->disk ?: config('filesystems.public_files');
        $storage = Storage::disk($disk);

        if (config('filesystems.disks.'.$disk.'.driver') !== 'local' && $storage->providesTemporaryUrls()) {
            return redirect()->away($storage->temporaryUrl($file->path, now()->addMinutes(5)));
        }

        return $storage->download($file->path, $file->filename);
    }

    /**
     * Remove a file, if it exists on disk
     *
     *
     * @throws Exception
     */
    public function removeFile(File $file): void
    {
        if (!Str::startsWith($file->path, 'http')) {
            Storage::disk($file->disk ?: config('filesystems.public_files'))
                ->delete($file->path);
        }

        $file->delete();
    }
}
