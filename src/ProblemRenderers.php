<?php

declare(strict_types=1);

namespace Staegi\ApiFoundation;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

/**
 * Answers every expected error as problem details. Register it in
 * bootstrap/app.php:
 *
 *     ->withExceptions(function (Exceptions $exceptions): void {
 *         $exceptions->render(fn (Throwable $e) => app(ProblemRenderers::class)->render($e));
 *     })
 *
 * The closure resolves the renderers only when an error is rendered, after all
 * service providers are registered.
 */
final readonly class ProblemRenderers
{
    /** Retry-After for a 429 whose exception does not name one. */
    private const DEFAULT_RETRY_AFTER_SECONDS = 60;

    public function __construct(private Problems $problems) {}

    /** The problem response for an expected error, or null to let Laravel render it. */
    public function render(Throwable $e): ?JsonResponse
    {
        // The specific HTTP errors come before the generic one.
        return match (true) {
            $e instanceof ValidationException => $this->validation($e),
            $e instanceof AuthenticationException => $this->authentication($e),
            $e instanceof AccessDeniedHttpException => $this->forbidden($e),
            $e instanceof NotFoundHttpException => $this->notFound($e),
            $e instanceof ThrottleRequestsException => $this->tooManyRequests($e),
            $e instanceof HttpException => $this->otherHttpErrors($e),
            default => null,
        };
    }

    private function validation(ValidationException $e): JsonResponse
    {
        return $this->problems->respond(
            StandardProblem::ValidationError,
            detail: $e->getMessage(),
            extensions: ['errors' => $e->errors()],
        );
    }

    /** Bearer token APIs: tell the client how to authenticate (RFC 6750). */
    private function authentication(AuthenticationException $e): JsonResponse
    {
        return $this->problems->respond(StandardProblem::Unauthenticated, headers: ['WWW-Authenticate' => 'Bearer']);
    }

    private function forbidden(AccessDeniedHttpException $e): JsonResponse
    {
        return $this->problems->respond(StandardProblem::Forbidden);
    }

    /** Unknown routes as well as findOrFail(), which Laravel turns into this exception. */
    private function notFound(NotFoundHttpException $e): JsonResponse
    {
        return $this->problems->respond(StandardProblem::NotFound);
    }

    private function tooManyRequests(ThrottleRequestsException $e): JsonResponse
    {
        $retryAfter = $e->getHeaders()['Retry-After'] ?? self::DEFAULT_RETRY_AFTER_SECONDS;

        return $this->problems->respond(
            StandardProblem::TooManyRequests,
            headers: ['Retry-After' => is_int($retryAfter) || is_string($retryAfter) ? $retryAfter : self::DEFAULT_RETRY_AFTER_SECONDS],
        );
    }

    private function otherHttpErrors(HttpException $e): JsonResponse
    {
        $status = $e->getStatusCode();

        return $this->problems->response(
            status: $status,
            type: Problems::ABOUT_BLANK,
            title: Response::$statusTexts[$status] ?? 'HTTP Error',
        );
    }
}
