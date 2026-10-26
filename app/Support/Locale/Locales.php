<?php

declare(strict_types=1);

namespace App\Support\Locale;

/**
 * Povolené jazyky a výběr jednoho z nich pro požadavek (4.2).
 *
 * Stará verze (`hooks/site_lang.php`) bere z `Accept-Language` první dva
 * znaky každé položky popořadě a co nezná, přeskočí; nakonec češtinu. Tady
 * totéž, jen podle vah `q` místo pořadí — a jazyk v URL nahradil explicitní
 * `?lang=`.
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
     * @param  string|null  $explicit  `?lang=` z požadavku
     * @param  array<string>  $accepted  jazyky z `Accept-Language`, seřazené podle vah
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
