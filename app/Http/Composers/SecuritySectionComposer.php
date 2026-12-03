<?php

declare(strict_types=1);

namespace App\Http\Composers;

use App\Contracts\Composer;
use App\Features\Profile\SecuritySection;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Hands every theme's `profile.security` partial the signed-in pilot's SecuritySection.
 */
class SecuritySectionComposer extends Composer
{
    public function __construct(private readonly Request $request) {}

    public function compose(View $view): void
    {
        $user = $this->request->user();

        if ($user instanceof User) {
            $view->with('security', SecuritySection::for($user, $this->request->session()));
        }
    }
}
