<?php

declare(strict_types=1);

namespace Staegi\ApiFoundation\Http\Middleware;

use Closure;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Request;
use Staegi\ApiFoundation\SupportedLocales;
use Symfony\Component\HttpFoundation\Response;

/**
 * Answers in the caller's language (Accept-Language) if the API supports it,
 * otherwise in the first supported one, and names it in Content-Language.
 */
final readonly class SetLocaleFromAcceptLanguage
{
    public function __construct(
        private Application $app,
        private SupportedLocales $locales,
    ) {}

    /** @param  Closure(Request): Response  $next */
    public function handle(Request $request, Closure $next): Response
    {
        $this->app->setLocale($request->getPreferredLanguage($this->locales->all) ?? $this->locales->default());

        $response = $next($request);
        $response->headers->set('Content-Language', $this->app->getLocale());

        return $response;
    }
}
