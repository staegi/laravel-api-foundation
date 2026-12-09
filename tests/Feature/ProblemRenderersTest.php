<?php

declare(strict_types=1);

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Staegi\ApiFoundation\Contracts\ProblemType;
use Staegi\ApiFoundation\Problems;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpException;

enum PaymentProblem: string implements ProblemType
{
    case NotConnected = 'payments-not-connected';

    public function slug(): string
    {
        return $this->value;
    }

    public function title(): string
    {
        return 'Payments Not Connected';
    }

    public function status(): int
    {
        return 409;
    }
}

beforeEach(function () {
    Route::post('/orders', fn (Request $request) => $request->validate(['name' => 'required', 'quantity' => 'required|integer']));
    Route::get('/private', fn () => throw new AuthenticationException);
    Route::get('/forbidden', fn () => throw new AccessDeniedHttpException);
    Route::get('/teapot', fn () => throw new HttpException(418));
    Route::get('/odd', fn () => throw new HttpException(599));
    Route::get('/broken', fn () => throw new RuntimeException('secret detail'));
    Route::get('/throttled', fn () => 'ok')->middleware('throttle:1,1');
    Route::get('/payments', fn () => app(Problems::class)->respond(PaymentProblem::NotConnected, detail: 'Connect Stripe first.', extensions: ['venue_id' => 'v-1']));
});

it('answers validation errors with the fields', function () {
    $response = $this->postJson('/orders', ['quantity' => 'many'])
        ->assertUnprocessable()
        ->assertHeader('Content-Type', Problems::CONTENT_TYPE)
        ->assertJsonPath('type', 'https://api.example.test/problems/validation-error')
        ->assertJsonPath('title', 'Validation Error')
        ->assertJsonPath('status', 422);

    expect(array_keys($response->json('errors')))->toBe(['name', 'quantity'])
        ->and($response->json('detail'))->toContain('(and 1 more error)');
});

it('translates the "more errors" note', function () {
    app()->setLocale('de');

    expect($this->postJson('/orders', [])->json('detail'))->toContain('(und 1 weiterer Fehler)');
});

it('answers the standard errors as problem details', function (string $method, string $url, int $status, string $type, string $title) {
    $this->json($method, $url)
        ->assertStatus($status)
        ->assertHeader('Content-Type', Problems::CONTENT_TYPE)
        ->assertExactJson(['type' => $type, 'title' => $title, 'status' => $status]);
})->with([
    'unauthenticated' => ['GET', '/private', 401, 'https://api.example.test/problems/unauthenticated', 'Unauthenticated'],
    'forbidden' => ['GET', '/forbidden', 403, 'https://api.example.test/problems/forbidden', 'Forbidden'],
    'unknown route' => ['GET', '/nowhere', 404, 'https://api.example.test/problems/not-found', 'Not Found'],
    'wrong method' => ['DELETE', '/orders', 405, 'about:blank', 'Method Not Allowed'],
    'other HTTP error' => ['GET', '/teapot', 418, 'about:blank', "I'm a teapot"],
    'unknown status' => ['GET', '/odd', 599, 'about:blank', 'HTTP Error'],
]);

it('tells a bearer client how to authenticate', function () {
    $this->getJson('/private')->assertHeader('WWW-Authenticate', 'Bearer');
});

it('says when to try again after too many requests', function () {
    $this->getJson('/throttled')->assertOk();

    $response = $this->getJson('/throttled')->assertTooManyRequests()->assertJsonPath('type', 'https://api.example.test/problems/too-many-requests');
    expect((int) $response->headers->get('Retry-After'))->toBeGreaterThan(0)->toBeLessThanOrEqual(60);
});

it('answers an unexpected error as a plain 500 problem without its message', function () {
    config(['app.debug' => false]);

    $response = $this->getJson('/broken')
        ->assertServerError()
        ->assertHeader('Content-Type', Problems::CONTENT_TYPE)
        ->assertExactJson(['type' => 'about:blank', 'title' => 'Internal Server Error', 'status' => 500]);

    expect($response->getContent())->not->toContain('secret detail');
});

it('leaves an unexpected error to Laravel in debug mode, for the trace', function () {
    config(['app.debug' => true]);

    $this->getJson('/broken')->assertServerError()->assertJsonPath('message', 'secret detail');
});

it('answers an application\'s own problem types with detail and extensions', function () {
    $this->getJson('/payments')
        ->assertStatus(409)
        ->assertExactJson([
            'type' => 'https://api.example.test/problems/payments-not-connected',
            'title' => 'Payments Not Connected',
            'status' => 409,
            'detail' => 'Connect Stripe first.',
            'venue_id' => 'v-1',
        ]);
});

it('takes the problem base URI from config, else from the app URL', function (?string $base, ?string $appUrl, string $uri) {
    config(['api-foundation.problem_base_uri' => $base, 'app.url' => $appUrl]);
    app()->forgetInstance(Problems::class);

    expect(app(Problems::class)->uri(PaymentProblem::NotConnected))->toBe($uri);
})->with([
    'configured' => ['https://docs.example.test/errors/', 'https://api.example.test', 'https://docs.example.test/errors/payments-not-connected'],
    'app URL' => [null, 'https://api.example.test/', 'https://api.example.test/problems/payments-not-connected'],
    'neither' => ['', null, '/problems/payments-not-connected'],
]);
