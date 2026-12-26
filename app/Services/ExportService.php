<?php

declare(strict_types=1);

namespace App\Services;

use App\Contracts\Service;
use League\Csv\CharsetConverter;
use League\Csv\Writer;

class ExportService extends Service
{
    public function openCsv(string $path): Writer
    {
        $writer = Writer::createFromPath($path, 'w+');
        CharsetConverter::addTo($writer, 'utf-8', 'utf-8');

        return $writer;
    }
}
