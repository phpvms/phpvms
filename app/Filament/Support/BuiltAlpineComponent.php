<?php

declare(strict_types=1);

namespace App\Filament\Support;

use Filament\Support\Assets\AlpineComponent;

/**
 * An Alpine component compiled by `pnpm run build` into the gitignored
 * resources/js/dist.
 *
 * `composer install` publishes the Filament assets before that build has run,
 * and `filament:assets` aborts on the first file it cannot read, leaving the
 * remaining assets unpublished. The component stays registered, so pages can
 * always resolve its URL.
 */
final class BuiltAlpineComponent extends AlpineComponent
{
    /**
     * `filament:assets` skips remote assets: there is no local file to copy.
     * The same holds until the component is built.
     */
    public function isRemote(): bool
    {
        return !is_file((string) $this->getPath()) || parent::isRemote();
    }
}
