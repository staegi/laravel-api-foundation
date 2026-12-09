# API foundation for Laravel

The building blocks every JSON API needs and every project otherwise solves a
little differently:

- **Problem details (RFC 9457)** for every error: validation, authentication,
  forbidden, not found, rate limit and plain HTTP errors, as
  `application/problem+json`. Your own error kinds plug in as an enum.
- **Lean pagination**: `data` plus `meta` with `current_page`, `per_page`,
  `total` and `last_page`, with default and maximum page size in one place.
- **Accept-Language**: the API answers in the caller's language if it supports
  it and names it in `Content-Language`.
- **Protected API docs**: basic auth for generated documentation outside local
  development.

Requires PHP 8.3 and Laravel 12 or 13, the versions that still receive security
fixes.

## Installation

```sh
composer require staegi/laravel-api-foundation
```

## Problem details

Register the renderers in `bootstrap/app.php`:

```php
use Staegi\ApiFoundation\ProblemRenderers;

->withExceptions(function (Exceptions $exceptions): void {
    $exceptions->render(fn (Throwable $e) => app(ProblemRenderers::class)->render($e));
})
```

The renderers are resolved only when an error is rendered, so the closure is
safe during bootstrap and `package:discover`. Any other exception answers a plain
500 (`about:blank`, `Internal Server Error`) without its message, which may hold
internals; it still goes to the log. With `APP_DEBUG=true`, `render()` returns
null for it instead, so Laravel shows the trace.

From then on, for example a failed validation answers:

```json
{
  "type": "https://api.example.com/problems/validation-error",
  "title": "Validation Error",
  "status": 422,
  "detail": "The name field is required.",
  "errors": { "name": ["The name field is required."] }
}
```

| Exception | Status | Type |
|---|---|---|
| `ValidationException` | 422 | `validation-error`, with `errors` |
| `AuthenticationException` | 401 | `unauthenticated`, with `WWW-Authenticate: Bearer` |
| `AccessDeniedHttpException` | 403 | `forbidden` |
| `NotFoundHttpException` (also `findOrFail()`, unknown routes) | 404 | `not-found` |
| `ThrottleRequestsException` | 429 | `too-many-requests`, with `Retry-After` |
| any other `HttpException` | its status | `about:blank` |
| any other exception | 500 | `about:blank`, without the message (not with `APP_DEBUG`) |

The type URIs start with `APP_URL/problems`; set `API_PROBLEM_BASE_URI` for
another base.

An API without a login page should not redirect guests:

```php
->withMiddleware(function (Middleware $middleware): void {
    $middleware->redirectGuestsTo(fn () => null);
})
```

### Own problem types

```php
use Staegi\ApiFoundation\Contracts\ProblemType;

enum OrderProblem: string implements ProblemType
{
    case AlreadyPaid = 'order-already-paid';

    public function slug(): string { return $this->value; }
    public function title(): string { return 'Order Already Paid'; }
    public function status(): int { return 409; }
}

return app(Problems::class)->respond(OrderProblem::AlreadyPaid, detail: 'Order 42 is paid.');
```

## Pagination

```php
use Staegi\ApiFoundation\Http\Resources\PaginatedCollection;
use Staegi\ApiFoundation\Pagination;

final class OrderCollection extends PaginatedCollection
{
    public $collects = OrderResource::class;
}

// In the controller or action: validate with Pagination::rules(), then
return new OrderCollection(Order::query()->paginate(Pagination::perPage($request)));
```

`Pagination::DEFAULT_PER_PAGE` (20) and `Pagination::MAX_PER_PAGE` (100) are
constants, so OpenAPI attributes can use them too.

## Accept-Language

List the languages in the published config (the first is the default) and add
the middleware to the API routes:

```php
// config/api-foundation.php
'locales' => ['de', 'en'],

// bootstrap/app.php
$middleware->api(append: [SetLocaleFromAcceptLanguage::class]);
```

The package brings the German text for Laravel's "(and 2 more errors)".

## Protecting the API docs

`ProtectApiDocs` puts generated docs (e.g. l5-swagger) behind basic auth outside
the environments in `api-foundation.docs.open_in` (default: `local`). Without
`API_DOCS_USERNAME` and `API_DOCS_PASSWORD` the docs stay closed instead of
opening for an empty login.

```php
// config/l5-swagger.php
'middleware' => [
    'api' => [ProtectApiDocs::class],
    'docs' => [ProtectApiDocs::class],
],
```

## License

MIT, see [LICENSE](LICENSE).
