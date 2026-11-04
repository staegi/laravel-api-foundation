<?php

declare(strict_types=1);

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Staegi\ApiFoundation\Http\Middleware\ProtectApiDocs;
use Staegi\ApiFoundation\Http\Middleware\SetLocaleFromAcceptLanguage;
use Staegi\ApiFoundation\Http\Resources\PaginatedCollection;
use Staegi\ApiFoundation\Pagination;
use Staegi\ApiFoundation\SupportedLocales;

final class ItemCollection extends PaginatedCollection
{
    public $collects = JsonResource::class;
}

it('validates page and page size within the shared limits', function (array $query, bool $valid) {
    expect(Validator::make($query, Pagination::rules())->passes())->toBe($valid);
})->with([
    'nothing' => [[], true],
    'page 2 of 100' => [['page' => 2, 'per_page' => Pagination::MAX_PER_PAGE], true],
    'page 0' => [['page' => 0], false],
    'too many' => [['per_page' => Pagination::MAX_PER_PAGE + 1], false],
    'none per page' => [['per_page' => 0], false],
]);

it('reads the page size or falls back to the default', function () {
    expect(Pagination::perPage(Request::create('/?per_page=5')))->toBe(5)
        ->and(Pagination::perPage(Request::create('/')))->toBe(Pagination::DEFAULT_PER_PAGE);
});

it('lists with a lean meta block instead of links', function () {
    Route::get('/items', fn () => new ItemCollection(new LengthAwarePaginator([['id' => 3], ['id' => 4]], 5, 2, 2)));

    $this->getJson('/items')->assertOk()->assertExactJson([
        'data' => [['id' => 3], ['id' => 4]],
        'meta' => ['current_page' => 2, 'per_page' => 2, 'total' => 5, 'last_page' => 3],
    ]);
});

it('answers in the caller\'s language if supported, else in the default', function (?string $acceptLanguage, string $locale) {
    config(['api-foundation.locales' => ['de', 'en']]);
    Route::middleware(SetLocaleFromAcceptLanguage::class)->get('/hello', fn () => app()->getLocale());

    // Without a value Symfony's test request would send its own "en-us".
    $this->get('/hello', ['Accept-Language' => $acceptLanguage ?? ''])
        ->assertSeeText($locale)
        ->assertHeader('Content-Language', $locale);
})->with([
    'English' => ['en-GB,en;q=0.9', 'en'],
    'German preferred' => ['fr;q=1, de;q=0.8, en;q=0.5', 'de'],
    'unsupported' => ['fr', 'de'],
    'no header' => [null, 'de'],
]);

it('needs at least one language', function (array $locales) {
    SupportedLocales::fromConfig($locales);
})->throws(InvalidArgumentException::class)->with([[[]], [['', null]]]);

describe('API docs', function () {
    beforeEach(function () {
        Route::middleware(ProtectApiDocs::class)->get('/api/documentation', fn () => 'docs');
        config(['api-foundation.docs.username' => 'docs', 'api-foundation.docs.password' => 's3cret']);
    });

    it('are open in the listed environments', function () {
        $this->app['env'] = 'local';

        $this->get('/api/documentation')->assertOk();
    });

    it('ask for a login elsewhere and accept only the right one', function () {
        $this->app['env'] = 'production';

        $this->get('/api/documentation')->assertUnauthorized()->assertHeader('WWW-Authenticate', 'Basic realm="API Documentation"');
        $this->withBasicAuth('docs', 'wrong')->get('/api/documentation')->assertUnauthorized();
        $this->withBasicAuth('docs', 's3cret')->get('/api/documentation')->assertOk();
    });

    it('stay closed without configured credentials, even to an empty login', function () {
        $this->app['env'] = 'production';
        config(['api-foundation.docs.password' => '']);

        $this->withBasicAuth('docs', '')->get('/api/documentation')->assertUnauthorized();
    });
});

it('takes the first configured language as the default', function () {
    expect(SupportedLocales::fromConfig(['', 'de', 7, 'en'])->default())->toBe('de')
        ->and(SupportedLocales::fromConfig(['', 'de', 7, 'en'])->all)->toBe(['de', 'en']);
});
