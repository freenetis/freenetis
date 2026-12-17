<?php

declare(strict_types=1);

namespace App\Support\Locale;

/**
 * As the legacy `hooks/site_lang.php`: the first two letters of each accepted language, unknown ones skipped, the default last.
 * Two deliberate differences: languages go by their `q` weights instead of their order, and `?lang=` replaces the language in the URL.
 */
final readonly class Locales
{
    /** @param  list<string>  $allowed */
    public function __construct(
        private array $allowed,
        private string $default,
    ) {}

    /** @return list<string> */
    public function all(): array
    {
        return $this->allowed;
    }

    public function default(): string
    {
        return $this->allows($this->default) ? $this->default : $this->allowed[0];
    }

    /**
     * @param  string|null  $explicit  the `?lang=` of the request
     * @param  array<string>  $accepted  the languages of `Accept-Language`, ordered by weight
     */
    public function negotiate(?string $explicit, array $accepted): string
    {
        foreach ([$explicit, ...array_values($accepted)] as $candidate) {
            $language = strtolower(substr((string) $candidate, 0, 2));

            if ($this->allows($language)) {
                return $language;
            }
        }

        return $this->default();
    }

    private function allows(string $language): bool
    {
        return in_array($language, $this->allowed, true);
    }
}
