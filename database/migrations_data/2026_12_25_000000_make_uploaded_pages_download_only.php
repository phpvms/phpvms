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
 * Data migration: HTML, SVG and XML files from the "Files" tab are served as downloads.
 * Move those on a local public disk to the private disk, behind the download route.
 * S3/R2 files and external URLs stay.
 *
 * A file that cannot be moved is logged and left as it was. Safe to run again.
 */
return new class() extends Migration
{
    private const array RUNNABLE = ['html', 'htm', 'xhtml', 'xht', 'shtml', 'mht', 'mhtml', 'svg', 'svgz', 'xml', 'xsl', 'xslt'];

    public function up(): void
    {
        $rows = DB::table('files')
            ->whereIn('ref_model_type', [Aircraft::class, Airline::class, Airport::class, Subfleet::class])
            ->get(['id', 'disk', 'path'])
            ->filter(fn (object $row): bool => !str_starts_with((string) $row->path, 'http')
                && in_array(strtolower(pathinfo((string) $row->path, PATHINFO_EXTENSION)), self::RUNNABLE, true));

        // Rows can share a file, so they move together.
        foreach ($rows->groupBy('path') as $path => $group) {
            try {
                $this->move((string) $path, $group->pluck('id')->all(), $group->first()->disk);
            } catch (Throwable $e) {
                Log::error('Could not move '.$path.' to the private disk: '.$e->getMessage());
            }
        }
    }

    /**
     * @param list<string> $ids
     */
    private function move(string $path, array $ids, ?string $disk): void
    {
        // A row already on the private disk means an earlier run stopped before the delete.
        $from = $disk === 'local' ? 'public' : ($disk ?: config('filesystems.public_files'));
        if (config('filesystems.disks.'.$from.'.driver') !== 'local') {
            return;
        }

        $source = Storage::disk($from);
        $target = Storage::disk('local');

        if (!$source->exists($path)) {
            if ($disk !== 'local') {
                Log::warning('File to move is missing: '.$path);
            }

            return;
        }

        if ($disk !== 'local') {
            $target->writeStream($path, $source->readStream($path));
        }

        if (!$target->exists($path) || $target->size($path) !== $source->size($path)) {
            Log::error('Could not copy '.$path.' to the private disk');

            return;
        }

        DB::table('files')->whereIn('id', $ids)->update(['disk' => 'local']);

        if (!$source->delete($path)) {
            Log::error('Could not delete the public copy of '.$path);
        }
    }
};
