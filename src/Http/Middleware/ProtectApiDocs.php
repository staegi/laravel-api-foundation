<?php

declare(strict_types=1);

namespace Staegi\ApiFoundation\Http\Middleware;

use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Staegi\ApiFoundation\DocsCredentials;
use Symfony\Component\HttpFoundation\Response;

/**
 * Puts the API documentation (e.g. l5-swagger's /api/documentation) behind
 * basic auth, except in the environments listed in api-foundation.docs.open_in.
 */
final readonly class ProtectApiDocs
{
    public function __construct(
        private Application $app,
        private DocsCredentials $credentials,
    ) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        if ($this->app->environment($this->credentials->openIn)) {
            return $next($request);
        }

        if ($this->credentials->match($request->getUser(), $request->getPassword())) {
            return $next($request);
        }

        return new Response('Unauthorized', Response::HTTP_UNAUTHORIZED, [
            'WWW-Authenticate' => 'Basic realm="API Documentation"',
        ]);
    }
}
