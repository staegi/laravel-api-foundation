<?php

declare(strict_types=1);

namespace Staegi\ApiFoundation;

use Illuminate\Http\JsonResponse;
use Staegi\ApiFoundation\Contracts\ProblemType;

/**
 * Builds RFC 9457 problem details responses (application/problem+json).
 *
 * @see https://www.rfc-editor.org/rfc/rfc9457
 */
final readonly class Problems
{
    /** RFC 9457 default type, for errors without a specific meaning. */
    public const ABOUT_BLANK = 'about:blank';

    public const CONTENT_TYPE = 'application/problem+json';

    public function __construct(private string $baseUri) {}

    /** Full type URI of a problem type, e.g. https://api.example.com/problems/not-found. */
    public function uri(ProblemType $type): string
    {
        return rtrim($this->baseUri, '/').'/'.$type->slug();
    }

    /**
     * @param  array<string, mixed>  $extensions  extra members, e.g. "errors" for validation
     * @param  array<string, string|int>  $headers
     */
    public function respond(
        ProblemType $type,
        ?string $detail = null,
        array $extensions = [],
        array $headers = [],
    ): JsonResponse {
        return $this->response($type->status(), $this->uri($type), $type->title(), $detail, $extensions, $headers);
    }

    /**
     * For cases without a problem type, e.g. about:blank for plain HTTP errors.
     *
     * @param  array<string, mixed>  $extensions
     * @param  array<string, string|int>  $headers
     */
    public function response(
        int $status,
        string $type,
        string $title,
        ?string $detail = null,
        array $extensions = [],
        array $headers = [],
    ): JsonResponse {
        $body = ['type' => $type, 'title' => $title, 'status' => $status];

        if ($detail !== null) {
            $body['detail'] = $detail;
        }

        return new JsonResponse(
            [...$body, ...$extensions],
            $status,
            [...$headers, 'Content-Type' => self::CONTENT_TYPE],
        );
    }
}
