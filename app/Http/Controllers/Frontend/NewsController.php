<?php

declare(strict_types=1);

namespace App\Http\Controllers\Frontend;

use App\Contracts\Controller;
use App\Exceptions\PageNotFound;
use App\Exceptions\Unauthorized;
use App\Models\News;
use Exception;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NewsController extends Controller
{
    /**
     * A single news item on its own page.
     *
     * Drafts (no published_at) and scheduled items (published_at in the future)
     * do not exist yet: 404. A private item is a members-only page: a guest gets
     * the same login redirect a private Page gives.
     *
     * The news section's modal asks for `?fragment=1` to get just the article
     * markup, so the same route serves the full page (without JavaScript) and
     * the modal's content.
     */
    public function show(Request $request, News $news): View
    {
        if ($news->published_at === null || $news->published_at->isFuture()) {
            throw new PageNotFound(new Exception('News not found'));
        }

        if (!$news->public && !Auth::check()) {
            throw new Unauthorized(new Exception('You must be logged in to view this page'));
        }

        if ($request->boolean('fragment')) {
            return view('news.fragment', ['news' => $news]);
        }

        return view('news.show', ['news' => $news]);
    }
}
