<?php

declare(strict_types=1);

namespace App\Features\Email\Actions;

use App\Support\Branding;
use Filament\Support\Colors\Color;
use Illuminate\Support\HtmlString;

/**
 * What a mail view needs to look like the airline's.
 */
final readonly class GetMailBranding
{
    public function __construct(private Branding $branding) {}

    /**
     * @return array{airline: string, mailLogo: ?string, accent: string, accentText: string, salutation: HtmlString}
     */
    public function handle(): array
    {
        $airline = $this->branding->name();
        $accent = $this->accent();

        return [
            'airline'    => $airline,
            'mailLogo'   => $this->branding->mailLogo(),
            'accent'     => $accent,
            'accentText' => Color::calculateContrastRatio($accent, '#ffffff') >= Color::calculateContrastRatio($accent, '#18181b')
                ? '#ffffff'
                : '#18181b',
            'salutation' => new HtmlString(e(__('Regards,'))."<br>\n".e($airline)),
        ];
    }

    /** The brand colour as hex: the setting may hold a palette name, which mail clients do not know. */
    private function accent(): string
    {
        $color = $this->branding->brandColor();

        return preg_match('/^#[0-9a-fA-F]{6}$/', $color) === 1
            ? $color
            : Color::convertToHex($this->branding->brandPalette()[600]);
    }
}
