<?php

namespace App\Support\Resources;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Pagination\AbstractPaginator;
use Override;

class CustomAnonymousResourceCollection extends AnonymousResourceCollection
{
    #[Override]
    public function toResponse($request): JsonResponse
    {
        return $this->resource instanceof AbstractPaginator
                    ? new CustomPaginatedResourceResponse($this)->toResponse($request)
                    : parent::toResponse($request);
    }
}
