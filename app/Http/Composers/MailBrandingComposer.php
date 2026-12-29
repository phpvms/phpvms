<?php

declare(strict_types=1);

namespace App\Http\Composers;

use App\Contracts\Composer;
use App\Support\Branding;
use Filament\Support\Colors\Color;
use Illuminate\Support\HtmlString;
use Illuminate\View\View;

/**
 * The airline's name, logo and colour, for every mail view.
 */
class MailBrandingComposer extends Composer
{
    public function __construct(private readonly Branding $branding) {}

    public function compose(View $view): void
    {
        $airline = $this->branding->name();
        $accent = $this->accent();

        $view->with([
            'airline'    => $airline,
            'mailLogo'   => $this->branding->mailLogo(),
            'accent'     => $accent,
            'accentText' => Color::calculateContrastRatio($accent, '#ffffff') >= Color::calculateContrastRatio($accent, '#18181b')
                ? '#ffffff'
                : '#18181b',
        ]);

        // Laravel's own mails sign with config('app.name')
        if ($view->name() === 'notifications::email' && empty($view->getData()['salutation'])) {
            $view->with('salutation', new HtmlString(e(__('Regards,'))."<br>\n".e($airline)));
        }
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
