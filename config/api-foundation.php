<?php

declare(strict_types=1);

return [

    // Base of the "type" URIs in problem responses: {base}/{slug}, e.g.
    // https://api.example.com/problems/not-found. Defaults to APP_URL/problems.
    'problem_base_uri' => env('API_PROBLEM_BASE_URI'),

    // Languages the API answers in, picked per request from Accept-Language.
    // The first one is the default. Each needs its translations in lang/.
    'locales' => ['en'],

    // Login for the API documentation (middleware ProtectApiDocs). Without both
    // values the docs stay closed outside the environments in "open_in".
    'docs' => [
        'username' => env('API_DOCS_USERNAME', ''),
        'password' => env('API_DOCS_PASSWORD', ''),
        'open_in' => ['local'],
    ],

];
