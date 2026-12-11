<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

/**
 * Data migration: before 8.0 the public disk's root was public/uploads, so award images,
 * attached files and any other upload still sit there. public/ is part of the image, so a
 * container rebuild loses them. Move every file onto the public_files disk under the same
 * relative path the database already stores (e.g. `awards/x.png`, `files/y.pdf`), then
 * delete the old file.
 *
 * A file that is already on the disk is left alone. Safe to run again. A failed copy
 * fails the migration, so it is not recorded and runs again on the next upgrade.
 */
return new class() extends Migration
{
    public function up(): void
    {
        $legacy = public_path('uploads');
        if (!is_dir($legacy)) {
            return;
        }

        $disk = Storage::disk(config('filesystems.public_files'));
        $failed = [];

        foreach (File::allFiles($legacy, hidden: true) as $file) {
            if ($file->getFilename() === '.gitignore') {
                continue;
            }

            $path = str_replace('\\', '/', $file->getRelativePathname());

            if (!$disk->exists($path)) {
                // Write to a temp path first so an interrupted copy never leaves a partial
                // file at the final path, where exists() would treat it as done.
                $dir = dirname($path);
                $tmp = ($dir === '.' ? '' : $dir.'/').'.'.$file->getFilename().'.tmp';
                $stream = fopen($file->getPathname(), 'rb');
                $written = $disk->writeStream($tmp, $stream);
                if (is_resource($stream)) {
                    fclose($stream);
                }

                if (!$written || !$disk->move($tmp, $path)) {
                    rescue(fn () => $disk->delete($tmp), report: false);
                    $failed[] = $path;

                    continue;
                }

                rescue(fn () => $disk->setVisibility($path, 'public'), report: false);
            }

            File::delete($file->getPathname());
        }

        if ($failed !== []) {
            throw new RuntimeException('Could not move uploads to the public files disk: '.implode(', ', $failed));
        }
    }
};
