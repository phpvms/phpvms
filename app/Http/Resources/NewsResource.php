<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Contracts\Resource;
use App\Models\News;
use Illuminate\Http\Request;
use Override;

/**
 * @mixin News
 */
class NewsResource extends Resource
{
    /**
     * Transform the resource into an array.
     */
    #[Override]
    public function toArray(Request $request): array
    {
        $res = parent::toArray($request);
        // API clients show the body as a web page
        $res['body'] = str($this->body)->sanitizeHtml()->toString();
        $res['user'] = [
            'id'   => $this->user->id,
            'name' => $this->user->name_private,
        ];

        return $res;
    }
}
