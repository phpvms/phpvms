<?php

use App\Models\Aircraft;
use App\Models\Airline;
use App\Models\Airport;
use App\Models\Subfleet;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * Data migration: files from the "Files" tab that a browser or web server may run
 * (pages and server scripts) are served as downloads.
 * Move those on a local public disk to the private disk, behind the download route.
 * S3/R2 files and external URLs stay.
 *
 * A file that cannot be moved is logged and left as it was. Safe to run again.
 */
return new class() extends Migration
{
    private const array RUNNABLE = ['html', 'htm', 'xhtml', 'xht', 'shtml', 'mht', 'mhtml', 'svg', 'svgz', 'xml', 'xsl', 'xslt',
        'php', 'php3', 'php4', 'php5', 'php7', 'phtml', 'pht', 'phps', 'phar', 'cgi', 'pl',
        'asp', 'aspx', 'asa', 'ashx', 'asmx', 'jsp', 'jspx'];

    public function up(): void
    {
        $rows = DB::table('files')
            ->whereIn('ref_model_type', [Aircraft::class, Airline::class, Airport::class, Subfleet::class])
            ->get(['id', 'disk', 'path'])
            ->filter(fn (object $row): bool => !str_starts_with((string) $row->path, 'http')
                && in_array(strtolower(pathinfo((string) $row->path, PATHINFO_EXTENSION)), self::RUNNABLE, true));

        // Rows can share a file, so they move together. The same path on another disk is another file.
        $groups = $rows->groupBy(fn (object $row): string => ($row->disk === 'local' ? 'public' : ($row->disk ?: config('filesystems.public_files'))).':'.$row->path);

        foreach ($groups as $key => $group) {
            [$from, $path] = explode(':', (string) $key, 2);

            try {
                $this->move($from, $path, $group->pluck('id')->all());
            } catch (Throwable $e) {
                Log::error('Could not move '.$path.' to the private disk: '.$e->getMessage());
            }
        }
    }

    /**
     * @param list<string> $ids
     */
    private function move(string $from, string $path, array $ids): void
    {
        if (config('filesystems.disks.'.$from.'.driver') !== 'local') {
            return;
        }

        $source = Storage::disk($from);
        $target = Storage::disk('local');

        // No public file and a private one means an earlier run finished this path.
        if (!$source->exists($path)) {
            if (!$target->exists($path)) {
                Log::warning('File to move is missing: '.$path);
            }

            return;
        }

        if (!$target->exists($path)) {
            $target->writeStream($path, $source->readStream($path));
        }

        // Never overwrite: a different file already at this path is left alone.
        if (!$target->exists($path) || $target->checksum($path) !== $source->checksum($path)) {
            Log::error('Could not copy '.$path.' to the private disk');

            return;
        }

        DB::table('files')->whereIn('id', $ids)->update(['disk' => 'local']);

        if (!$source->delete($path)) {
            Log::error('Could not delete the public copy of '.$path);
        }
    }
};
