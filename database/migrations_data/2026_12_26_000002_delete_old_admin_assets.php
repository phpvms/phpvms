<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\File;

/**
 * An upgrade copies the new files over the old ones, so the 7.x admin assets and CKEditor's
 * 17 MB would stay behind. ckeditor.js stays: it is now the stub that 7.x add-on pages load.
 */
return new class() extends Migration
{
    public function up(): void
    {
        // Both roots: a split layout copies public/ into public_html/, and would copy them back.
        foreach (array_unique([public_path(), base_path('public')]) as $public) {
            // A folder the server may not touch must not stop the upgrade.
            rescue(fn () => File::deleteDirectory($public.'/assets/admin'));
            rescue(fn () => $this->deleteCkeditor($public.'/assets/vendor/ckeditor4'));
        }
    }

    private function deleteCkeditor(string $dir): void
    {
        if (!File::isDirectory($dir)) {
            return;
        }

        // File::directories() would skip the hidden .github folder.
        foreach (new FilesystemIterator($dir) as $entry) {
            if ($entry->isDir()) {
                File::deleteDirectory($entry->getPathname());
            } elseif ($entry->getFilename() !== 'ckeditor.js') {
                File::delete($entry->getPathname());
            }
        }
    }
};
