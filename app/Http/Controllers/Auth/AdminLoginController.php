<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Contracts\Controller;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * `/admin/login`: the admin panel has no login page of its own, so this sends the visitor
 * to the site's login (Fortify, with two-factor, passkeys and social sign-in) and back to
 * the panel afterwards. Kept for bookmarks and for the installer, which ends here.
 */
final class AdminLoginController extends Controller
{
    public function __invoke(Request $request): RedirectResponse
    {
        $panelUrl = Filament::getPanel('admin')->getUrl();

        if ($request->user() !== null) {
            return redirect()->to($panelUrl);
        }

        if (!$request->session()->has('url.intended')) {
            redirect()->setIntendedUrl($panelUrl);
        }

        return redirect()->route('login');
    }
}
