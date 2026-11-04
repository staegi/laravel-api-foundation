<?php

declare(strict_types=1);

namespace Staegi\ApiFoundation;

/** Basic auth login for the API documentation (config api-foundation.docs). */
final readonly class DocsCredentials
{
    public function __construct(
        public string $username,
        public string $password,
        /** @var list<string> environments where the docs are open without a login */
        public array $openIn,
    ) {}

    /** Without both values the docs stay closed rather than open to an empty login. */
    public function isConfigured(): bool
    {
        return $this->username !== '' && $this->password !== '';
    }

    /** Compares in constant time, so the response time reveals nothing. */
    public function match(?string $username, ?string $password): bool
    {
        return $this->isConfigured()
            && hash_equals($this->username, (string) $username)
            && hash_equals($this->password, (string) $password);
    }
}
