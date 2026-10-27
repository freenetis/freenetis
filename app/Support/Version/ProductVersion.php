<?php

declare(strict_types=1);

namespace App\Support\Version;

/**
 * Verze produktu (5.3) — jediné místo, kde je číslo zapsané.
 *
 * Do vydání nese `-dev`, aby se záloha nebo hlášení z vývojového buildu
 * nedaly splést s vydanou 2.0.0. Číslo je nezávislé na verzi schématu,
 * kontraktu i API; co spolu funguje, říká verze kontraktu, ne tohle.
 */
final readonly class ProductVersion
{
    public const string NUMBER = '2.0.0-dev';

    /** @param  string|null  $build  krátký hash commitu, ze kterého je image */
    public function __construct(private ?string $build) {}

    public function number(): string
    {
        return self::NUMBER;
    }

    public function build(): ?string
    {
        return $this->build;
    }

    /** Číslo i s buildem, jak ho SemVer zapisuje: `2.0.0-dev+be577199`. */
    public function full(): string
    {
        return $this->build === null ? self::NUMBER : self::NUMBER.'+'.$this->build;
    }
}
