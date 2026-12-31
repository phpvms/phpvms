<?php

declare(strict_types=1);

namespace App\Filament\Setup\Concerns;

use BackedEnum;

/**
 * The airside account shell for a setup page. It needs no database, theme or
 * addon link, so it works before the install and under any site theme.
 */
trait UsesSetupLayout
{
    public function getLayout(): string
    {
        return 'filament.setup.layout';
    }

    /** The layout draws the heading itself. */
    public function hasLogo(): bool
    {
        return false;
    }

    public function getHeading(): string
    {
        return '';
    }

    /** The one line below the title. */
    abstract public function getIntro(): string;

    public function getCardWidth(): string
    {
        return 'max-w-3xl';
    }

    /**
     * An icon makes it the narrow card with its head, like the sign-in page;
     * without one the title sits in the hero over a wide card, like registration.
     */
    public function getCardIcon(): ?BackedEnum
    {
        return null;
    }
}
