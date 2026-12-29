<?php

declare(strict_types=1);

namespace App\Features\Email\Actions;

use App\Features\Assets\AssetTypes;
use App\Models\Asset;
use App\Services\ImageUploadService;
use App\Support\Branding;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Imagick;
use ImagickPixel;
use Intervention\Image\Constraint;
use Intervention\Image\ImageManager;
use Throwable;

/**
 * The PNG copy of the logo that mail shows, as mail clients do not all read SVG
 * or WebP. It never throws: without the copy, mail shows the airline name alone.
 */
final readonly class MakeMailLogo
{
    public function __construct(
        private Branding $branding,
        private AssetTypes $types,
        private ImageUploadService $images,
    ) {}

    public function handle(Asset $logo): void
    {
        try {
            // First, so a failure never leaves the previous logo in mail
            $this->branding->forget(Branding::KEY_LOGO_MAIL);

            // A link logo has no file to read
            if ($logo->isLink()) {
                return;
            }

            $contents = (string) Storage::disk($logo->diskName())->get($logo->path);

            $png = $this->types->extensionFor((string) $logo->content_type) === 'svg'
                ? $this->fromSvg($contents)
                : $this->fromRaster($contents);

            if ($png !== null) {
                $this->branding->store(Branding::KEY_LOGO_MAIL, $png);
            }
        } catch (Throwable $throwable) {
            Log::warning('MakeMailLogo: could not make the mail logo: '.$throwable->getMessage());
        }
    }

    /** Keeps the shape: a mail has room for a wide logo. */
    private function fromRaster(string $contents): string
    {
        $manager = new ImageManager(['driver' => $this->images->webpDriver() ?? $this->images->rasterDriver() ?? 'gd']);

        return (string) $manager->make($contents)->resize(480, 96, function (Constraint $constraint): void {
            $constraint->aspectRatio();
            $constraint->upsize();
        })->encode('png');
    }

    /** Only Imagick reads SVG. */
    private function fromSvg(string $contents): ?string
    {
        if (!extension_loaded('imagick')) {
            return null;
        }

        $image = new Imagick();
        $image->setBackgroundColor(new ImagickPixel('transparent'));
        $image->setResolution(300, 300);
        $image->readImageBlob($contents, 'logo.svg');
        $image->thumbnailImage(480, 96, true);
        $image->setImageFormat('png32');

        return $image->getImageBlob();
    }
}
