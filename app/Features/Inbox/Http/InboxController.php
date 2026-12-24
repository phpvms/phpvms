<?php

declare(strict_types=1);

namespace App\Features\Inbox\Http;

use App\Contracts\Controller;
use App\Features\Inbox\Actions\OpenNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View as ViewFactory;
use Laracasts\Flash\Flash;

class InboxController extends Controller
{
    public function index(): View
    {
        // The inbox is drawn by the airside theme; other themes have no view
        abort_unless(ViewFactory::exists('inbox.index'), 404);

        return view('inbox.index');
    }

    public function open(Request $request, string $id, OpenNotification $open): RedirectResponse
    {
        $url = $open->handle($request->user(), $id);

        if ($url === null) {
            Flash::error(__('inbox.unavailable'));

            return to_route('frontend.inbox.index');
        }

        return redirect()->to($url);
    }
}
