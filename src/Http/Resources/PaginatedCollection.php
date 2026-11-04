<?php

declare(strict_types=1);

namespace Staegi\ApiFoundation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\ResourceCollection;

/**
 * Base for paginated lists: "data" plus a lean "meta" block (current_page,
 * per_page, total, last_page) instead of Laravel's links and paginator internals.
 */
abstract class PaginatedCollection extends ResourceCollection
{
    /**
     * @param  array<string, mixed>  $paginated
     * @param  array<string, mixed>  $default
     * @return array{meta: array{current_page: mixed, per_page: mixed, total: mixed, last_page: mixed}}
     */
    public function paginationInformation(Request $request, array $paginated, array $default): array
    {
        return [
            'meta' => [
                'current_page' => $paginated['current_page'] ?? null,
                'per_page' => $paginated['per_page'] ?? null,
                'total' => $paginated['total'] ?? null,
                'last_page' => $paginated['last_page'] ?? null,
            ],
        ];
    }
}
