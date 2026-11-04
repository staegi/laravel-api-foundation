<?php

declare(strict_types=1);

namespace Staegi\ApiFoundation;

use InvalidArgumentException;

/** The languages the API answers in (config api-foundation.locales). */
final readonly class SupportedLocales
{
    /** @param  non-empty-list<string>  $all  the first one is the default */
    public function __construct(public array $all) {}

    /** @param  array<mixed>  $configured */
    public static function fromConfig(array $configured): self
    {
        $locales = array_values(array_filter($configured, fn (mixed $locale): bool => is_string($locale) && $locale !== ''));
        if ($locales === []) {
            throw new InvalidArgumentException('api-foundation.locales needs at least one language.');
        }

        return new self($locales);
    }

    public function default(): string
    {
        return $this->all[0];
    }
}
