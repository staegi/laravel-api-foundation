<?php

declare(strict_types=1);

namespace Staegi\ApiFoundation;

use Illuminate\Http\Request;

/**
 * Page size rules shared by every list endpoint (?page=…&per_page=…), so default
 * and maximum live in one place. Constants, so OpenAPI attributes can use them.
 */
final class Pagination
{
    public const DEFAULT_PER_PAGE = 20;

    public const MAX_PER_PAGE = 100;

    /** @return array<string, list<string>> */
    public static function rules(): array
    {
        return [
            'page' => ['sometimes', 'integer', 'min:1'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
        ];
    }

    /** The validated page size of the request, or the default. */
    public static function perPage(Request $request): int
    {
        return $request->integer('per_page', self::DEFAULT_PER_PAGE);
    }
}
