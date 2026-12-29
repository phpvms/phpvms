<?php

declare(strict_types=1);

namespace App\Features\Email\Composers;

use App\Contracts\Composer;
use App\Features\Email\Actions\GetMailBranding;
use Illuminate\View\View;

/**
 * The airline's name, logo and colour, for every mail view.
 */
class MailBrandingComposer extends Composer
{
    public function __construct(private readonly GetMailBranding $branding) {}

    public function compose(View $view): void
    {
        $branding = $this->branding->handle();

        // Laravel's own mails sign with config('app.name')
        if ($view->name() !== 'notifications::email' || !empty($view->getData()['salutation'])) {
            unset($branding['salutation']);
        }

        $view->with($branding);
    }
}
