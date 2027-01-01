<?php

namespace App\Http\Controllers\Api;

use App\Contracts\Controller;
use App\Http\Resources\NewsResource;
use App\Models\News;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NewsController extends Controller
{
    /**
     * Return the visible news items, paginated.
     *
     * Visibility is the model's `visible` scope: published items only, and
     * private ones only when ApiAuthOptional attached an authenticated API
     * client (legacy api_key or Passport token) to the request.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $limit = paginate_limit($request->integer('limit') ?: null);

        $news = News::with('user')
            ->visible()
            ->latestPublished()
            ->paginate($limit)
            ->appends($request->except(['page', 'user']));

        return NewsResource::collection($news);
    }
}
